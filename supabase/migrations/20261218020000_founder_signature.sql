alter table public.site_settings
  add column founder_signature text
  check (
    founder_signature is null
    or founder_signature like 'site/signatures/%'
  );
