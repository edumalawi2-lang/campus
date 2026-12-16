create table if not exists public.site_settings (
  setting_key text primary key check (setting_key = 'homepage'),
  hero_image text check (hero_image is null or hero_image like 'site/hero/%'),
  updated_at timestamptz not null default now(),
  updated_by uuid references auth.users (id) on delete set null
);

insert into public.site_settings (setting_key)
values ('homepage')
on conflict (setting_key) do nothing;

alter table public.site_settings enable row level security;

drop policy if exists "Homepage settings are public"
  on public.site_settings;

create policy "Homepage settings are public"
  on public.site_settings for select
  using (setting_key = 'homepage');

drop policy if exists "Admins update homepage settings"
  on public.site_settings;

create policy "Admins update homepage settings"
  on public.site_settings for update to authenticated
  using (
    setting_key = 'homepage'
    and public.has_role(auth.uid(), array['admin'])
  )
  with check (
    setting_key = 'homepage'
    and public.has_role(auth.uid(), array['admin'])
    and updated_by = auth.uid()
  );
