create extension if not exists pgcrypto;

create table public.profiles (
  id uuid primary key references auth.users (id) on delete cascade,
  name text not null default '',
  profile_image text,
  profile_bio text not null default '' check (char_length(profile_bio) <= 300),
  created_at timestamptz not null default now(),
  updated_at timestamptz not null default now()
);

create table public.user_roles (
  user_id uuid not null references auth.users (id) on delete cascade,
  role text not null check (role in ('admin', 'reporter', 'writer', 'editor', 'publisher')),
  created_at timestamptz not null default now(),
  primary key (user_id, role)
);

create table public.user_role_requests (
  id bigint generated always as identity primary key,
  user_id uuid not null references auth.users (id) on delete cascade,
  role text not null check (role in ('reporter', 'writer', 'editor', 'publisher')),
  status text not null default 'pending' check (status in ('pending', 'approved', 'rejected')),
  requested_at timestamptz not null default now(),
  reviewed_at timestamptz,
  reviewed_by uuid references auth.users (id) on delete set null
);

create index user_role_requests_status_requested_idx
  on public.user_role_requests (status, requested_at);

create table public.news_categories (
  id bigint generated always as identity primary key,
  slug text not null unique check (char_length(slug) <= 80),
  name text not null check (char_length(name) between 2 and 100),
  description text not null default '' check (char_length(description) <= 500),
  created_at timestamptz not null default now()
);

insert into public.news_categories (slug, name, description)
values
  ('campus', 'Campus', 'Ideas, questions and conversations from around Mzuzu University.'),
  ('student-life', 'Student Life', 'Perspectives on learning, community and everyday campus life.'),
  ('voices', 'Voices', 'Opinion, reflection and ideas from the campus community.')
on conflict (slug) do nothing;

create table public.articles (
  id uuid primary key default gen_random_uuid(),
  author_id uuid not null references auth.users (id) on delete restrict,
  category_id bigint not null references public.news_categories (id) on delete restrict,
  slug text not null unique check (char_length(slug) <= 190),
  title text not null check (char_length(title) between 5 and 180),
  excerpt text not null check (char_length(excerpt) between 10 and 500),
  body text not null check (char_length(body) between 30 and 50000),
  featured_image text,
  status text not null default 'draft' check (status in ('draft', 'review', 'approved', 'published')),
  review_note text not null default '' check (char_length(review_note) <= 1000),
  created_at timestamptz not null default now(),
  updated_at timestamptz not null default now(),
  published_at timestamptz
);

create index articles_status_published_at_idx
  on public.articles (status, published_at desc);
create index articles_author_updated_idx
  on public.articles (author_id, updated_at desc);

create or replace function public.guard_article_changes()
returns trigger
language plpgsql
set search_path = public
as $$
begin
  if old.status = 'published' then
    raise exception 'published stories cannot be changed';
  end if;

  if new.status <> old.status
     and current_setting('campus.allow_article_transition', true) is distinct from 'true' then
    raise exception 'use a newsroom workflow action to change story status';
  end if;

  if new.status = 'published' and new.featured_image is null then
    raise exception 'a featured image is required to publish';
  end if;

  return new;
end;
$$;

create trigger guard_article_changes
  before update on public.articles
  for each row execute procedure public.guard_article_changes();

create table public.custom_pages (
  id uuid primary key default gen_random_uuid(),
  title text not null check (char_length(title) between 2 and 160),
  slug text not null unique check (char_length(slug) between 1 and 100),
  body text not null,
  status text not null default 'draft' check (status in ('draft', 'published')),
  created_by uuid references auth.users (id) on delete set null,
  updated_by uuid references auth.users (id) on delete set null,
  created_at timestamptz not null default now(),
  updated_at timestamptz not null default now(),
  published_at timestamptz
);

create or replace function public.has_role(target_user_id uuid, required_roles text[])
returns boolean
language sql
stable
security definer
set search_path = public
as $$
  select exists (
    select 1
    from public.user_roles
    where user_id = target_user_id
      and role = any(required_roles)
  );
$$;

create or replace function public.handle_new_user()
returns trigger
language plpgsql
security definer
set search_path = public
as $$
declare
  requested_role text;
begin
  insert into public.profiles (id, name)
  values (new.id, left(coalesce(new.raw_user_meta_data ->> 'full_name', ''), 80));

  if jsonb_typeof(new.raw_user_meta_data -> 'requested_roles') = 'array' then
    for requested_role in
      select distinct value
      from jsonb_array_elements_text(new.raw_user_meta_data -> 'requested_roles')
    loop
      if requested_role in ('reporter', 'writer', 'editor', 'publisher') then
        insert into public.user_role_requests (user_id, role)
        values (new.id, requested_role);
      end if;
    end loop;
  end if;

  return new;
end;
$$;

create trigger on_auth_user_created
  after insert on auth.users
  for each row execute procedure public.handle_new_user();

create or replace function public.initialize_first_admin(target_user_id uuid)
returns void
language plpgsql
security definer
set search_path = public
as $$
begin
  if coalesce(auth.role(), '') <> 'service_role'
     and auth.uid() is distinct from target_user_id then
    raise exception 'not authorized';
  end if;

  perform pg_advisory_xact_lock(hashtext('campus_buzz_initial_admin'));
  if exists (select 1 from public.user_roles where role = 'admin') then
    raise exception 'initial administrator setup is closed';
  end if;

  insert into public.user_roles (user_id, role)
  values (target_user_id, 'admin');
end;
$$;

revoke all on function public.initialize_first_admin(uuid) from public, anon, authenticated;
grant execute on function public.initialize_first_admin(uuid) to service_role;

create or replace function public.review_role_request(request_id bigint, approve boolean)
returns void
language plpgsql
security definer
set search_path = public
as $$
declare
  request_row public.user_role_requests%rowtype;
begin
  if not public.has_role(auth.uid(), array['admin']) then
    raise exception 'not authorized';
  end if;

  select * into request_row
  from public.user_role_requests
  where id = request_id and status = 'pending'
  for update;

  if not found then
    raise exception 'pending role request not found';
  end if;

  if approve then
    insert into public.user_roles (user_id, role)
    values (request_row.user_id, request_row.role)
    on conflict do nothing;
  end if;

  update public.user_role_requests
  set status = case when approve then 'approved' else 'rejected' end,
      reviewed_at = now(),
      reviewed_by = auth.uid()
  where id = request_row.id;
end;
$$;

create or replace function public.submit_article(article_id uuid)
returns void
language plpgsql
security definer
set search_path = public
as $$
begin
  perform set_config('campus.allow_article_transition', 'true', true);
  update public.articles
  set status = 'review', review_note = '', updated_at = now()
  where id = article_id
    and author_id = auth.uid()
    and status = 'draft'
    and featured_image is not null
    and public.has_role(auth.uid(), array['admin', 'reporter', 'writer', 'editor']);

  if not found then
    raise exception 'article is not eligible for submission';
  end if;
end;
$$;

create or replace function public.review_article(article_id uuid, review_action text, feedback text default '')
returns void
language plpgsql
security definer
set search_path = public
as $$
declare
  next_status text;
begin
  if not public.has_role(auth.uid(), array['admin', 'publisher']) then
    raise exception 'not authorized';
  end if;

  if review_action = 'publish' then
    next_status := 'published';
    if not exists (
      select 1 from public.articles
      where id = article_id and status in ('review', 'approved') and featured_image is not null
    ) then
      raise exception 'article is not ready to publish';
    end if;
  elsif review_action = 'request_changes' and char_length(trim(feedback)) between 1 and 1000 then
    next_status := 'draft';
  else
    raise exception 'invalid review action or feedback';
  end if;

  perform set_config('campus.allow_article_transition', 'true', true);
  update public.articles
  set status = next_status,
      review_note = case when review_action = 'request_changes' then trim(feedback) else '' end,
      published_at = case when next_status = 'published' then now() else null end,
      updated_at = now()
  where id = article_id and status in ('review', 'approved');

  if not found then
    raise exception 'article is not awaiting review';
  end if;
end;
$$;

alter table public.profiles enable row level security;
alter table public.user_roles enable row level security;
alter table public.user_role_requests enable row level security;
alter table public.news_categories enable row level security;
alter table public.articles enable row level security;
alter table public.custom_pages enable row level security;

create policy "Profiles are public for newsroom directory"
  on public.profiles for select using (true);
create policy "Users update their own profile"
  on public.profiles for update to authenticated
  using (id = auth.uid()) with check (id = auth.uid());

create policy "Roles are visible for public staff directory"
  on public.user_roles for select using (true);
create policy "Admins manage roles"
  on public.user_roles for all to authenticated
  using (public.has_role(auth.uid(), array['admin']))
  with check (public.has_role(auth.uid(), array['admin']));

create policy "Users read own role requests"
  on public.user_role_requests for select to authenticated
  using (user_id = auth.uid() or public.has_role(auth.uid(), array['admin']));
create policy "Users create own role requests"
  on public.user_role_requests for insert to authenticated
  with check (user_id = auth.uid() and status = 'pending');
create policy "Admins update role requests"
  on public.user_role_requests for update to authenticated
  using (public.has_role(auth.uid(), array['admin']))
  with check (public.has_role(auth.uid(), array['admin']));

create policy "Categories are public"
  on public.news_categories for select using (true);
create policy "Admins manage categories"
  on public.news_categories for all to authenticated
  using (public.has_role(auth.uid(), array['admin']))
  with check (public.has_role(auth.uid(), array['admin']));

create policy "Published articles and newsroom work are visible"
  on public.articles for select
  using (
    status = 'published'
    or author_id = auth.uid()
    or public.has_role(auth.uid(), array['admin', 'publisher', 'editor'])
  );
create policy "Eligible newsroom users create drafts"
  on public.articles for insert to authenticated
  with check (
    author_id = auth.uid()
    and status = 'draft'
    and public.has_role(auth.uid(), array['admin', 'reporter', 'writer', 'editor'])
  );
create policy "Authors edit drafts and publishers manage stories"
  on public.articles for update to authenticated
  using (
    (author_id = auth.uid() and status = 'draft')
    or public.has_role(auth.uid(), array['admin', 'publisher'])
  )
  with check (
    (author_id = auth.uid() and status = 'draft')
    or public.has_role(auth.uid(), array['admin', 'publisher'])
  );
create policy "Admins delete stories"
  on public.articles for delete to authenticated
  using (public.has_role(auth.uid(), array['admin']));

create policy "Published custom pages are public"
  on public.custom_pages for select using (
    status = 'published' or public.has_role(auth.uid(), array['admin'])
  );
create policy "Admins manage custom pages"
  on public.custom_pages for all to authenticated
  using (public.has_role(auth.uid(), array['admin']))
  with check (public.has_role(auth.uid(), array['admin']));

insert into storage.buckets (id, name, public, file_size_limit, allowed_mime_types)
values (
  'newsroom-media',
  'newsroom-media',
  false,
  5242880,
  array['image/jpeg', 'image/png', 'image/webp']
)
on conflict (id) do update
set public = false,
    file_size_limit = excluded.file_size_limit,
    allowed_mime_types = excluded.allowed_mime_types;

create policy "Users read their own newsroom media"
  on storage.objects for select to authenticated
  using (
    bucket_id = 'newsroom-media'
    and (storage.foldername(name))[1] = auth.uid()::text
  );
create policy "Users upload their own newsroom media"
  on storage.objects for insert to authenticated
  with check (
    bucket_id = 'newsroom-media'
    and (storage.foldername(name))[1] = auth.uid()::text
  );
create policy "Users update or delete their own newsroom media"
  on storage.objects for update to authenticated
  using (
    bucket_id = 'newsroom-media'
    and (storage.foldername(name))[1] = auth.uid()::text
  )
  with check (
    bucket_id = 'newsroom-media'
    and (storage.foldername(name))[1] = auth.uid()::text
  );
create policy "Users delete their own newsroom media"
  on storage.objects for delete to authenticated
  using (
    bucket_id = 'newsroom-media'
    and (storage.foldername(name))[1] = auth.uid()::text
  );
