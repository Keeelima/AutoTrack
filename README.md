# TrackCar – controle de estoque de veículos

Sistema web em **PHP 8.2+** (PDO, sem framework) com duas áreas:

- **Vitrine pública** (`/`): qualquer visitante consulta os anúncios, pesquisa, filtra e abre o anúncio completo, sem conta nem login. O botão **“Quero Comprar!”** abre o WhatsApp do vendedor responsável.
- **Área do vendedor** (login em `/vendedor/entrar`): cadastro, edição, status, fotos (até 5, com capa), arquivamento/restauração, indicadores, CSV e perfil do vendedor.

> **Atualizando uma instalação da v1?** Vá direto para a seção **2.A – Atualizar a v1 (migração)**.

> Fora do escopo (de propósito): app móvel, integração com sites de venda, pagamento/reserva/conclusão de compra no site, financeiro, cadastro de clientes/compradores, histórico e relatórios de vendas, cadastro público de vendedores, gráficos.

---

## 1. Estrutura

```
TrackCar/
├── .htaccess              encaminha tudo para public/ (uso em htdocs/Sites/TrackCar)
├── public/                ÚNICA pasta que o navegador enxerga
│   ├── index.php          ponto de entrada: inicialização, sessão, cabeçalhos, rotas
│   ├── .htaccess          front controller (rewrite) e bloqueios
│   └── assets/            css/ e js/
├── app/
│   ├── bootstrap.php      carrega classes (require_once) e configuração
│   ├── routes.php         tabela de rotas
│   ├── Core/              Router, Request, Session, Csrf, Auth, View, Database, Logger...
│   ├── Controllers/       Public (vitrine), Auth, Profile, Vehicle, Photo, Report
│   ├── Services/          PhotoService, CsvExporter, LoginThrottle, WhatsApp
│   ├── Repositories/      todo SQL (PDO + prepared statements)
│   ├── Validation/        normalização e validação no servidor
│   └── Templates/         HTML (escapado com e()); partials/ = trechos reutilizados (filtros)
├── config/
│   ├── config.php         padrões + leitura de local.php (sem credenciais)
│   └── local.example.php  modelo; copie para local.php (NÃO versionado)
├── database/trackcar.sql  instalação completa do banco novo
├── database/migrations/001_vitrine_vendedores.sql   migração incremental v1 → v2
├── bin/create-admin.php   cria o primeiro administrador (somente linha de comando)
├── bin/manage-sellers.php lista/cria/atualiza/desativa/transfere/exclui vendedores (CLI)
└── storage/               photos/ logs/ sessions/ – fora do acesso público
```

Todo `app/`, `config/`, `database/`, `bin/` e `storage/` tem `.htaccess` com `Require all denied` e, além disso, as regras de rewrite só entregam o conteúdo de `public/`. As fotos **não** ficam em pasta pública: saem por `GET /fotos/{id}`, que exige login.

---

## 2. Instalação no XAMPP (passo a passo)

Pré-requisitos: XAMPP com PHP 8.2 ou superior, Apache e MySQL/MariaDB. Extensões PHP usadas: `pdo_mysql`, `mbstring`, `fileinfo` e `gd` (todas vêm ativadas no XAMPP; `exif` é opcional e só corrige a rotação de fotos de celular).

### 2.1 Copiar o projeto
Coloque a pasta em `C:\xampp\htdocs\Sites\TrackCar` (deve existir `C:\xampp\htdocs\Sites\TrackCar\public\index.php`).

### 2.2 Importar o banco (phpMyAdmin) — instalação NOVA
1. Abra o painel do XAMPP e inicie **Apache** e **MySQL**.
2. Acesse `http://localhost/phpmyadmin`.
3. **Não selecione nenhum banco** na barra lateral. Clique na aba **Importar**.
4. Escolha `database/trackcar.sql` e clique em **Importar**.
5. O script cria o banco `trackcar` (utf8mb4 / utf8mb4_unicode_ci) e as tabelas `admins`, `vehicles`, `vehicle_photos`, `login_attempts`. Não há veículos de exemplo, usuários nem senhas.

> Já tem a v1 instalada? **Não** importe este arquivo: siga a seção 2.A.

**Se já existir um banco chamado `trackcar`:** o `CREATE DATABASE` falha de propósito e **nada é apagado ou alterado**. Decida você: (a) se for um banco antigo sem valor, apague-o manualmente no phpMyAdmin e importe de novo; (b) se tiver dados, faça backup (aba *Exportar*) ou renomeie-o antes; (c) para usar outro nome, edite as duas linhas `CREATE DATABASE`/`USE` do `.sql` e ajuste `name` em `config/local.php`.

### 2.A Atualizar a v1 (migração manual, sem perder dados)

1. **Confirme qual banco o site usa:** abra `config/local.php` e veja `'name'` (padrão `trackcar`). No phpMyAdmin confira que esse banco tem as tabelas `admins` e `vehicles`.
2. **Backup:** no phpMyAdmin clique no banco → aba **Exportar** → *Rápido* → *Executar*, e guarde o `.sql`. Copie também a pasta `storage/photos/`.
3. **Copie os arquivos novos** por cima da pasta do projeto, **mantendo** seu `config/local.php` e a pasta `storage/` (o zip não traz nenhum dos dois).
4. **Migração:** no phpMyAdmin **clique no banco** (barra lateral) → aba **Importar** → `database/migrations/001_vitrine_vendedores.sql` → *Importar*. Ela é incremental e pode ser repetida sem efeito. Requer MariaDB 10.2+ (o do XAMPP).
   O que ela faz: adiciona `admins.phone` e `admins.role` (as contas atuais viram `admin`), adiciona `vehicles.seller_id` com chave estrangeira para `admins`, **atribui os veículos já cadastrados ao administrador de menor id** e garante `deleted_at`/`thumb_path`. Nada é apagado.
5. **Cadastre o WhatsApp do administrador:** entre em `/vendedor/entrar` → **Meu perfil** → preencha o telefone. Até lá o botão “Quero Comprar!” dos anúncios dele fica desativado (“contato indisponível”).
6. **Confira:** `SELECT COUNT(*) FROM vehicles WHERE seller_id IS NULL;` deve dar 0. Se quiser outro responsável pelos veículos antigos: `php bin/manage-sellers.php transfer --from=ANTIGO@x.com --to=NOVO@x.com`.
7. (Opcional, depois do passo 6 dar 0) `ALTER TABLE vehicles MODIFY seller_id INT UNSIGNED NOT NULL;` iguala o rigor de uma instalação nova.

O arquivo `database/trackcar.sql` agora representa o esquema completo atual, mas **serve só para banco novo**; ele nunca é executado pela aplicação.

### 2.3 Configurar a conexão (sem versionar senha)
1. Copie `config/local.example.php` para `config/local.php`.
2. Edite os dados do banco. No XAMPP recém-instalado o usuário é `root` sem senha — **aceitável só para testes no seu computador**.
3. Para uso real, crie um usuário com privilégios mínimos (phpMyAdmin → aba SQL):

```sql
CREATE USER 'trackcar_app'@'localhost' IDENTIFIED BY 'COLOQUE-UMA-SENHA-FORTE';
GRANT SELECT, INSERT, UPDATE, DELETE ON trackcar.* TO 'trackcar_app'@'localhost';
FLUSH PRIVILEGES;
```
e use `'user' => 'trackcar_app'` no `local.php`. (A aplicação não precisa de CREATE/DROP/ALTER.)

`config/local.php` está no `.gitignore`. Alternativa: variáveis de ambiente `TRACKCAR_DB_HOST`, `_PORT`, `_NAME`, `_USER`, `_PASSWORD`.

### 2.4 Criar o primeiro administrador (linha de comando)
Não existe cadastro público de vendedores. (Se você migrou a v1, já tem administrador: pule este passo.) Abra o **Prompt de Comando** e rode:

```bat
cd C:\xampp\htdocs\Sites\TrackCar
C:\xampp\php\php.exe bin\create-admin.php
```
Informe nome, e-mail, telefone/WhatsApp e senha (mínimo 12 caracteres, máximo 72 bytes). A senha é digitada **sem aparecer na tela**, nunca vai por argumento e é gravada apenas como `password_hash()`. Para pular as perguntas de nome/e-mail: `php bin\create-admin.php --name="Maria Silva" --email=maria@empresa.com`. Para criar **vendedores** (perfil comum) use `bin/manage-sellers.php` (seção 4).

### 2.5 Acessar
Com Apache e MySQL ligados: **`http://localhost/Sites/TrackCar/`** abre a **vitrine pública**. O vendedor entra pelo botão “Trocar para vendedor” (ou direto em `/vendedor/entrar`) e cai no painel.

O `.htaccess` da raiz manda tudo para `public/`; isso exige `mod_rewrite` (ativo no XAMPP) e `AllowOverride All` para o `htdocs` (padrão do XAMPP). Se as páginas derem 404 ou o CSS não carregar, veja a seção *Problemas comuns*.

### 2.6 (Recomendado) VirtualHost apontando para `public/`
Assim o domínio nem enxerga a raiz do projeto. Em `C:\xampp\apache\conf\extra\httpd-vhosts.conf` acrescente:

```apache
<VirtualHost *:80>
    ServerName trackcar.local
    DocumentRoot "C:/xampp/htdocs/Sites/TrackCar/public"
    <Directory "C:/xampp/htdocs/Sites/TrackCar/public">
        AllowOverride All
        Require all granted
    </Directory>
</VirtualHost>
```
Depois: (1) em `C:\Windows\System32\drivers\etc\hosts` (editor como administrador) adicione `127.0.0.1 trackcar.local`; (2) reinicie o Apache; (3) acesse `http://trackcar.local/`. O sistema detecta sozinho que está na raiz do domínio.

### 2.7 Limites de upload do PHP
Cada foto pode ter até 5 MB e cada envio até 5 fotos (≈ 25 MB). Em `C:\xampp\php\php.ini`:

```ini
upload_max_filesize = 6M
post_max_size       = 32M
max_file_uploads    = 20
memory_limit        = 256M
```
Reinicie o Apache. Se `post_max_size` for excedido, o PHP descarta o formulário inteiro; o sistema detecta isso e mostra uma mensagem clara (erro 413).

---

## 3. Rotas, métodos e permissões

Níveis: **Público** = qualquer visitante · **Vendedor** = logado (revalidado no banco a cada requisição) · **Dono/Admin** = o vendedor que cadastrou o veículo **ou** um administrador. Visitante em rota de vendedor → `302` para `/vendedor/entrar`. Vendedor em veículo de outro → `403`.

| Método | Rota | Acesso | O que faz |
|---|---|---|---|
| GET | `/` e `/buscar` | Público | vitrine: cards, pesquisa, filtros (preço, ano, status), paginação |
| GET | `/carros/{id}` | Público | anúncio completo (até 5 fotos, capa, vendedor, “Quero Comprar!”). Arquivado/inexistente → `404` |
| GET | `/fotos/{id}` (`?t=1` miniatura) | Público* | imagem. *Só fotos de anúncios não arquivados; as de arquivados exigem login |
| GET | `/vendedor/entrar` | Público | login (tela já existente) |
| POST | `/vendedor/entrar` | Público | autentica (CSRF, limite de tentativas) → `303 /veiculos` (painel) |
| GET | `/login` | Público | endereço antigo → `301 /vendedor/entrar` |
| POST | `/vendedor/sair` | Vendedor | logout (CSRF) → `303 /` |
| GET | `/vendedor/perfil` | Vendedor | perfil do próprio vendedor |
| POST | `/vendedor/perfil` | Vendedor | altera nome, telefone/WhatsApp e (opcional) senha |
| GET | `/painel` | Vendedor | atalho → `302 /veiculos` |
| GET | `/veiculos` | Vendedor | painel: estoque + contadores + busca/filtros + paginação (vê todo o estoque) |
| GET | `/veiculos/arquivados` | Vendedor | arquivados |
| GET | `/veiculos/novo` | Vendedor | formulário de cadastro (“Carro cadastrado por {você}”) |
| POST | `/veiculos` | Vendedor | cria; `seller_id` = quem está logado → `303 /veiculos/{id}` |
| GET | `/veiculos/{id}` | Vendedor | detalhes internos (inclui placa e vendedor) |
| GET | `/veiculos/{id}/editar` | Dono/Admin | formulário + gestão de fotos |
| POST | `/veiculos/{id}` | Dono/Admin | atualiza |
| POST | `/veiculos/{id}/status` | Dono/Admin | disponível / reservado / vendido |
| GET | `/veiculos/{id}/arquivar` | Dono/Admin | só a tela de confirmação (não altera) |
| POST | `/veiculos/{id}/arquivar` · `/restaurar` | Dono/Admin | arquiva (`deleted_at`) / restaura |
| POST | `/veiculos/{id}/fotos` | Dono/Admin | envia fotos (até 5 no total) |
| POST | `/fotos/{id}/capa` · `/excluir` | Dono/Admin | define capa / remove foto |
| GET | `/relatorios/estoque.csv` | Vendedor | CSV com os mesmos filtros da listagem (`visao=arquivados` p/ arquivados) |

Parâmetros GET (vitrine, painel e CSV): `q`, `status`, `price_min`, `price_max`, `year_min`, `year_max`, `sort` (`created_at|price|year|brand|plate`), `dir`, `page`.

Códigos: `303` após POST bem-sucedido (PRG) · `404` inexistente/arquivado na vitrine · `405` com `Allow` · `403` CSRF inválido ou veículo de outro vendedor · `413` envio acima de `post_max_size` · `422` validação · `401` login incorreto · `429` limite de tentativas · `500` genérico (detalhes em `storage/logs`).

**Perfis:** `admin` gerencia todos os anúncios; `seller` só os que cadastrou. Todos os vendedores logados **veem** o estoque inteiro e os contadores. O perfil de cada conta só muda por CLI.

---

## 4. Vendedores, WhatsApp e propagação de dados

**Provisionar vendedores (sem cadastro público)** — na pasta do projeto:

```bat
C:\xampp\php\php.exe bin\manage-sellers.php list
C:\xampp\php\php.exe bin\manage-sellers.php create --name="Maria Silva" --email=maria@empresa.com --phone="(12) 98888-7777" --role=seller
C:\xampp\php\php.exe bin\manage-sellers.php update --email=maria@empresa.com --phone="(12) 97777-6666"
C:\xampp\php\php.exe bin\manage-sellers.php deactivate --email=maria@empresa.com
C:\xampp\php\php.exe bin\manage-sellers.php transfer --from=maria@empresa.com --to=joao@empresa.com
C:\xampp\php\php.exe bin\manage-sellers.php delete --email=maria@empresa.com
```
- A senha é lida sem eco. `--role=admin` cria outro administrador.
- **Excluir** só funciona para conta **sem anúncios** (e o banco também impede por chave estrangeira). Para sair da empresa: `transfer` (passa todos os anúncios, inclusive arquivados) e depois `delete`. Não é possível desativar/rebaixar o último administrador ativo.
- Cada vendedor altera o próprio **nome, telefone e senha** em **Meu perfil**.

**Como os anúncios acompanham o vendedor:** o anúncio guarda só o `seller_id`; nome e telefone são lidos da conta a cada visualização. Mudou o nome/WhatsApp no perfil (ou por CLI) → **todos** os anúncios do vendedor, antigos e novos, já mostram o dado novo. Não há cópia de texto.

**WhatsApp (“Quero Comprar!”)**
- O telefone é normalizado no servidor para dígitos em formato internacional (`5512988887777`). Aceita `(12) 98888-7777`, `12988887777`, `+55 12 98888-7777` e outro país com `+`. Sem `+`, assume Brasil (DDD + número).
- O link é montado **no servidor** como `https://wa.me/{telefone-do-vendedor-do-veículo}?text={mensagem codificada}`, com marca, modelo, ano e nº do anúncio. Não existe número global nem URL vinda do navegador.
- Só fica ativo se o veículo está **disponível**, o vendedor está **ativo** e tem telefone válido. Reservado/vendido (ou contato indisponível) → botão desativado com a explicação em texto. O site não faz pagamento, reserva nem conclusão de compra.

---

## 5. Segurança – o que está implementado

- **Autenticação:** `password_hash()`/`password_verify()`, mensagem genérica para qualquer falha (e-mail inexistente ou senha errada), verificação de senha sempre executada (sem diferença de tempo), limite de **5 falhas por e-mail+IP em 15 min** (e 20 por IP), `session_regenerate_id(true)` no login, sessão encerrada no logout e após 2 h sem atividade.
- **Sessão:** modo estrito, só cookie, `HttpOnly`, `SameSite=Lax`, `Secure` automático quando houver HTTPS; arquivos de sessão em `storage/sessions`.
- **Controle de acesso no servidor** em cada rota (o roteador exige login antes de chamar o controlador) e **autorização por dono** em toda alteração de veículo/foto (`403`). Esconder botões não é usado como proteção.
- **Vitrine:** não envia placa, e-mail, `seller_id` nem datas internas; busca por placa só por correspondência exata e completa (evita varrer placas); anúncios arquivados dão `404` e suas fotos não são públicas; visitantes não recebem cookie de sessão.
- **CSRF** em todo POST (token por sessão, `hash_equals`); nenhuma alteração por GET.
- **SQL:** somente prepared statements reais (`EMULATE_PREPARES=false`); ordenação por allowlist; `LIKE` com curingas escapados.
- **XSS:** saída sempre escapada (`e()`), nenhum `innerHTML` no JavaScript, CSP restritiva (`script-src 'self'; style-src 'self'`, sem inline), `X-Content-Type-Options`, `X-Frame-Options`, `Referrer-Policy`.
- **Fotos:** só JPEG/PNG/WebP; o **conteúdo** é validado (`finfo` + `getimagesize` coerentes), limite de 5 MB e 24 megapixels, reprocessadas pelo GD (remove EXIF e qualquer carga embutida), nomes aleatórios, gravadas em `storage/photos` (negado ao Apache, sem execução de scripts) e entregues por `/fotos/{id}` (públicas só para anúncios ativos), com `nosniff` e CSP `sandbox`. O limite de 5 é garantido no banco (`position` 1..5 único por veículo) e por trava de linha no servidor.
- **Erros:** nada de stack trace, SQL, caminhos ou credenciais para o usuário; detalhes em `storage/logs/` (privado).
- **CSV:** células de texto que começam com `=`, `+`, `-`, `@`, TAB ou CR recebem `'` na frente (neutraliza fórmulas).

---

## 6. Decisões assumidas

1. **Placa única inclusive entre arquivados** (restrição `UNIQUE` do banco). Para reutilizar a placa de um veículo arquivado, restaure-o e edite-o. A mensagem de erro avisa que ele pode estar arquivado.
2. **Formato da placa:** antigo (`ABC-1234`) ou Mercosul (`ABC1D23`); gravada sem hífen e em maiúsculas.
3. **Ano:** de 1900 até o ano atual + 1. **Preço:** maior que zero, até R$ 99.999.999,99; aceita `45.900,00`, `45900,50`, `45900.50`, `R$ 45.000`. Atenção: `45.000` (ponto + 3 dígitos) é lido como quarenta e cinco mil.
4. **Marca** em MAIÚSCULAS com espaços normalizados e texto livre (a lista de sugestões é só um `datalist`); **cor** com inicial maiúscula; **modelo** como digitado (espaços normalizados).
5. **Arquivar** exige uma página de confirmação (funciona sem JavaScript). Veículo arquivado não pode ser editado nem receber fotos até ser restaurado.
6. **Indicadores** contam todo o estoque **ativo** (não arquivado) e não mudam com os filtros; o número filtrado aparece acima da tabela.
7. **Foto:** além de definir capa, é possível **remover** foto (necessário para respeitar o limite de 5). O texto alternativo é informado no envio; se vazio, é gerado ("Foto 2 de HONDA Civic 2020"). A primeira foto enviada vira a capa. Quando a capa é removida, a foto de menor posição assume.
8. **CSV:** separador `;`, decimal `,` e BOM UTF-8 (abre direto no Excel em português). Colunas: ID, Marca, Modelo, Ano, Cor, Placa, Preço (R$), Status, Cadastrado em. Limite de 50 mil linhas por exportação.
9. **Paginação:** 12 veículos por página (`app.per_page` em `config`).
10. **403:** como só existe o papel "administrador", o `403` é usado para CSRF inválido; administrador desativado (`is_active = 0`) perde a sessão na próxima requisição.
11. **Vendedor = conta de `admins`** (a tabela existente), com `role` `admin`/`seller`; as contas da v1 viram `admin`. `seller_id` aceita NULL só para não quebrar a migração; a aplicação sempre o preenche e a vitrine mostra “vendedor da TrackCar” (botão desativado) se faltar.
12. **Veículos antigos** recebem o administrador de menor id como vendedor na migração; troque com `transfer`.
13. **Vitrine:** não mostra placa em lugar nenhum; cor, ano, preço e status são públicos. Ordem padrão: mais recentes.
14. **Login:** o endereço mudou para `/vendedor/entrar` (o antigo `/login` redireciona); após o login o vendedor vai para `/veiculos` (painel).
15. Sem JavaScript o sistema continua utilizável (a prévia de fotos e o aviso de "carregando" são melhorias progressivas).

---

## 7. Operação

- **Backup:** exporte o banco `trackcar` no phpMyAdmin **e** copie `storage/photos/` (as fotos não ficam no banco).
- **Logs:** `storage/logs/app-AAAA-MM-DD.log` (aplicação) e `storage/logs/php-error.log` (erros PHP). Não contêm senhas.
- **Desativar um vendedor:** `php bin/manage-sellers.php deactivate --email=...` (os anúncios continuam, com o botão de compra desativado, até transferir).
- **Redefinir senha:** não há recuperação por e-mail nesta versão; apague a linha do administrador e rode `bin/create-admin.php` de novo, ou grave um novo `password_hash` gerado por `php -r "echo password_hash('nova-senha-longa', PASSWORD_DEFAULT);"`.
- **Teste rápido sem Apache** (opcional): `php -S 127.0.0.1:8080 -t public public/index.php` na pasta do projeto.

## 8. Problemas comuns

| Sintoma | Causa provável / solução |
|---|---|
| "Sistema não configurado" | falta `config/local.php` (passo 2.3) |
| Erro 500 genérico após configurar | veja `storage/logs/app-*.log`; geralmente usuário/senha do banco errados ou banco não importado |
| `create-admin` diz "Não foi possível gravar no banco" | MySQL desligado, `config/local.php` errado ou SQL não importado |
| 404 em todas as páginas ou CSS sem estilo | `mod_rewrite` desligado ou `AllowOverride None`. Em `C:\xampp\apache\conf\httpd.conf` confirme `LoadModule rewrite_module` e `AllowOverride All` no `<Directory "C:/xampp/htdocs">`; reinicie o Apache. Se ainda falhar, adicione `RewriteBase /Sites/TrackCar/` abaixo de `RewriteEngine On` no `.htaccess` da raiz, ou use o VirtualHost (2.6) |
| Links apontam para o caminho errado | defina `'app' => ['base_path' => '/Sites/TrackCar']` em `config/local.php` (ou `''` no VirtualHost) |
| "Os arquivos enviados somam mais do que o servidor aceita" | aumente `post_max_size`/`upload_max_filesize` (2.7) |
| Vendedor recebe 403 ao editar | o veículo é de outro vendedor; peça a um administrador ou use `transfer` |
| Foto rejeitada | só JPEG/PNG/WebP reais, até 5 MB e 24 megapixels; arquivos renomeados ou corrompidos são recusados |
| "Muitas tentativas" no login | aguarde 15 minutos, ou apague as linhas de `login_attempts` no phpMyAdmin |
| “Quero Comprar!” desativado num anúncio disponível | o vendedor está sem telefone válido ou inativo: `manage-sellers list` e `update --phone=...` (ou “Meu perfil”) |
| Erro 1452/1451 ao migrar | há veículo apontando para um vendedor inexistente; confira `SELECT * FROM vehicles WHERE seller_id NOT IN (SELECT id FROM admins)` |
| `Unknown column 'seller_id'` / `'phone'` | a migração (2.A) ainda não foi importada no banco que o `config/local.php` usa |
| Cookie de sessão não persiste em HTTPS | defina `'session' => ['secure' => true]` em `local.php` e acesse sempre por HTTPS |
| Acentos quebrados no CSV | abra pelo Excel normalmente (o arquivo tem BOM); no LibreOffice escolha UTF-8 e separador `;` |
