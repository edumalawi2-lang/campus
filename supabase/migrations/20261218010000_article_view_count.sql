alter table public.articles
  add column view_count bigint not null default 0
  constraint articles_view_count_nonnegative check (view_count >= 0);

create or replace function public.increment_article_views(article_id uuid)
returns bigint
language plpgsql
security definer
set search_path = public
as $$
declare
  updated_count bigint;
begin
  update public.articles as story
  set view_count = story.view_count + 1
  where story.id = increment_article_views.article_id
    and story.status = 'published'
  returning story.view_count into updated_count;

  if not found then
    raise exception 'published article not found';
  end if;

  return updated_count;
end;
$$;

revoke all on function public.increment_article_views(uuid) from public;
grant execute on function public.increment_article_views(uuid) to anon, authenticated;
