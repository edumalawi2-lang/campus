alter table public.articles
  add column if not exists is_flash boolean not null default false,
  add column if not exists is_top boolean not null default false,
  add column if not exists is_breaking boolean not null default false,
  add column if not exists is_trending boolean not null default false;

create index if not exists articles_flash_published_at_idx
  on public.articles (published_at desc)
  where status = 'published' and is_flash = true;
create index if not exists articles_top_published_at_idx
  on public.articles (published_at desc)
  where status = 'published' and is_top = true;
create index if not exists articles_breaking_published_at_idx
  on public.articles (published_at desc)
  where status = 'published' and is_breaking = true;
create index if not exists articles_trending_published_at_idx
  on public.articles (published_at desc)
  where status = 'published' and is_trending = true;

create or replace function public.guard_article_changes()
returns trigger
language plpgsql
set search_path = public
as $$
begin
  if old.status = 'published'
     and (
       new.author_id is distinct from old.author_id
       or new.category_id is distinct from old.category_id
       or new.slug is distinct from old.slug
       or new.title is distinct from old.title
       or new.excerpt is distinct from old.excerpt
       or new.body is distinct from old.body
       or new.featured_image is distinct from old.featured_image
       or new.status is distinct from old.status
       or new.review_note is distinct from old.review_note
       or new.created_at is distinct from old.created_at
     ) then
    raise exception 'published story content cannot be changed';
  end if;

  if new.status = 'published' and new.featured_image is null then
    raise exception 'a featured image is required to publish';
  end if;

  if new.status <> old.status
     and current_setting('campus.allow_article_transition', true) is distinct from 'true' then
    raise exception 'use a newsroom workflow action';
  end if;

  return new;
end;
$$;
