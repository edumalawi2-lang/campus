create or replace function public.handle_new_user()
returns trigger
language plpgsql
security definer
set search_path = public
as $$
declare
  requested_role text;
begin
  insert into public.profiles (id, name, profile_bio)
  values (
    new.id,
    left(coalesce(new.raw_user_meta_data ->> 'full_name', ''), 80),
    left(coalesce(new.raw_user_meta_data ->> 'profile_bio', ''), 300)
  );

  if jsonb_typeof(new.raw_user_meta_data -> 'requested_roles') = 'array' then
    for requested_role in
      select distinct value
      from jsonb_array_elements_text(new.raw_user_meta_data -> 'requested_roles')
    loop
      if requested_role in ('reporter', 'writer', 'editor', 'publisher') then
        insert into public.user_roles (user_id, role)
        values (new.id, requested_role)
        on conflict (user_id, role) do nothing;
      end if;
    end loop;
  end if;

  return new;
end;
$$;
