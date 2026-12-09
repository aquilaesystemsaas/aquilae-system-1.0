-- Supabase > SQL Editor > cole e execute
create table if not exists sites (slug text primary key, data jsonb not null, updated_at timestamptz default now());
alter table sites enable row level security;
create policy "leitura publica" on sites for select using (true);
create policy "escrita sem login (insert)" on sites for insert with check (true);
create policy "escrita sem login (update)" on sites for update using (true) with check (true);
insert into storage.buckets (id,name,public) values ('corretor','corretor',true) on conflict do nothing;
create policy "fotos leitura" on storage.objects for select using (bucket_id='corretor');
create policy "fotos envio" on storage.objects for insert with check (bucket_id='corretor');
create policy "fotos troca" on storage.objects for update using (bucket_id='corretor');
-- Sem login, quem souber o endereço do painel pode editar. Antes de entregar ao cliente, ative o login.
