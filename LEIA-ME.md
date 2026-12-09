# Site + painel do corretor (salva sozinho, sem serviços de terceiros)

## O que você precisa
Uma hospedagem com **PHP** (praticamente toda hospedagem compartilhada tem: Hostinger, HostGator, Locaweb, UOL Host etc.).
O Netlify "arrastar e soltar" **não** serve para salvar, porque ele só guarda arquivos fixos.

## Passo a passo
1. Abra o arquivo `config.php` e troque `troque-esta-senha` pela sua senha. (Sem trocar, o salvamento fica bloqueado de propósito.)
2. Envie TODOS os arquivos desta pasta para a pasta pública da hospedagem (`public_html`), pelo Gerenciador de Arquivos ou FTP.
3. Abra `seusite.com.br/painel/` (renomeie a pasta `painel` para algo difícil de adivinhar, ex.: `painel-k7x2q`).
4. O chip no topo deve mostrar **"Online · Servidor"**. Edite o que quiser e clique em **Salvar**: na primeira vez ele pede a senha do config.php.
5. Abra `seusite.com.br` em qualquer aparelho: já aparece atualizado.

## Observações
- As fotos ficam na pasta `uploads/` e os textos em `data/`. Faça backup dessas duas pastas de vez em quando.
- Se o painel disser que não conseguiu gravar, dê permissão de escrita (755 ou 775) às pastas `data` e `uploads`.
- Cada corretor é um `slug` (botão "+ Nova" no painel). Para um domínio por cliente, copie o projeto e troque o `SLUG` no `config.js`.
- Troque a senha do `config.php` sempre que entregar o painel a alguém.
- Sem PHP, o painel cai em "Modo local" (salva só no navegador). O Supabase (`supabase.sql` + `config.js`) continua como alternativa.

## Quero vender meu imóvel (pedidos de avaliação)
- O site tem a seção **"Quero vender seu imóvel?"**. O proprietário preenche nome, WhatsApp, tipo, bairro, valor (opcional) e envia até 8 fotos. Ao enviar, aparece "Enviado".
- Nada é mandado para o WhatsApp: o pedido cai no painel, na aba **Avaliação de imóvel** (com um número de pedidos novos ao lado), com fotos, dados e botão "Chamar no WhatsApp".
- Em cada pedido o corretor muda o status (novo, em contato, avaliado, captado, perdido), escreve anotações ou exclui.
- Os pedidos ficam em `data/leads/` e as fotos em `uploads/<slug>/leads/` (entram no backup junto com `data/` e `uploads/`).
- Funciona só com hospedagem PHP. Sem PHP, o painel entra em "Modo local" e o pedido fica salvo apenas no navegador de quem testou. No Supabase o envio de pedidos não está disponível.
- O texto da seção é editado em **Conteúdo do Site > Vender imóvel**.
- Proteções: campo-armadilha contra robôs, limite de 5 envios por hora por visitante e de 500 pedidos por corretor.

## Aplicativo (painel na tela inicial do celular)
- A aba **Aplicativo** do painel explica, passo a passo, como adicionar o painel à tela inicial no Android (Chrome) e no iPhone (Safari), e tem o endereço do painel com botão de copiar.
- Os arquivos `painel/manifest.json` e `painel/icon-*.png` fazem o ícone e o nome aparecerem direito. Para trocar o ícone, substitua os três PNG (180, 192 e 512 px) mantendo os nomes.
- Funciona melhor com o site em **https** (a maioria das hospedagens já oferece).

## Tela de login do painel (Aquilae Systems)
- Ao abrir o painel aparece a tela de login (e-mail, senha, "Esqueci minha senha"), com a logo em `painel/aquilae-logo.png` e fundo animado.
- **Em testes**, o botão **Entrar** entra direto, sem conferir e-mail e senha, e "Esqueci minha senha" só mostra a mensagem, sem enviar e-mail. Isso é controlado por `LOGIN_TESTE=true` no fim de `painel/index.html`.
- O celular lembra que você entrou. O botão **Sair** (no menu do painel) volta para a tela de login.
- A senha do `config.php` continua sendo pedida na primeira vez que você clica em Salvar. Ela é separada deste login.
- Quando for ligar a autenticação de verdade, troque `LOGIN_TESTE` para `false` e conecte o formulário ao banco de dados.

- Visual do login em dourado. A logo usada é `painel/aquilae-logo-dourada.png` (versão em tons de ouro da logo original, que continua em `painel/aquilae-logo.png`). Para voltar à logo prateada, troque o nome do arquivo no `<img>` e no `mask:url(...)` do login.

## Lista de imóveis: 4 na página inicial + "Ver todos"
- A página inicial mostra só **4 imóveis**: primeiro os marcados com ★ (Destaque na página inicial) e depois os mais recentes. Com 4 ou menos imóveis, o botão "Ver todos" não aparece.
- O botão **Ver todos os imóveis (N)** abre a página `#todos` dentro do próprio site, com busca por bairro ou nome, tipo, quartos, faixa de preço e Comprar/Alugar. O botão voltar do celular retorna para a página inicial, e o link `seusite/#todos` pode ser compartilhado.
- A busca "Busque seu imóvel" do topo também leva para essa página, já com os filtros aplicados.
- No painel, em **Imóveis**, a coluna **Início** (★) liga e desliga o destaque, e o mesmo está dentro da edição de cada imóvel.
- No celular os cards ficam compactos (foto à esquerda), cabendo bem mais imóveis por tela.
