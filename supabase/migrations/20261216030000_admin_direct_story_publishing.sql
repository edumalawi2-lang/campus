create or replace function public.review_article(
  article_id uuid,
  review_action text,
  feedback text default ''
)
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
      select 1
      from public.articles
      where id = article_id
        and featured_image is not null
        and (
          status in ('review', 'approved')
          or (
            status = 'draft'
            and public.has_role(auth.uid(), array['admin'])
          )
        )
    ) then
      raise exception 'article is not ready to publish';
    end if;
  elsif review_action = 'request_changes'
    and char_length(trim(feedback)) between 1 and 1000 then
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
  where id = article_id
    and (
      status in ('review', 'approved')
      or (
        review_action = 'publish'
        and status = 'draft'
        and public.has_role(auth.uid(), array['admin'])
      )
    );

  if not found then
    raise exception 'article is not awaiting review';
  end if;
end;
$$;
