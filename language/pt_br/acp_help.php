<?php
/**
 * Advanced Login — ACP help. Generated from docs/tutorial_*.txt by docs/build_help.py; edit the tutorial and rebuild.
 */
if (!defined('IN_PHPBB')) { exit; }
if (empty($lang) || !is_array($lang)) { $lang = []; }

$lang = array_merge($lang, [
	'AL_HELP_SECTIONS' => 'PROVIDER,PANEL,HTTPS,EMAIL_LOGIN,MAGIC,OTP,TOTP,RECOVERY,SECRETS,GOOGLE,GITHUB,DISCORD,LINKING,SESSIONS,DEVICES,ALERTS,AUDIT,PASSKEYS,TROUBLESHOOTING,UPDATING,SECURITY',
	'AL_HELP_PROVIDER_TITLE' => 'Ativando o provedor de autenticação',
	'AL_HELP_PROVIDER_BODY' => '<p>A instalação da extensão não altera automaticamente o provedor de autenticação do fórum.</p>
<p>Para ativá-lo:</p>
<ol><li>Acesse o ACP.</li><li>Entre na aba Geral.</li><li>Localize Comunicação do cliente.</li><li>Acesse Autenticação.</li><li>Selecione o provedor advancedlogin.</li><li>Salve as configurações.</li><li>Acesse a aba Extensões &gt; Advanced Login.</li></ol>
<p><strong><span style="color:#BF0000">Importante:</span></strong> mantenha sua sessão administrativa aberta e utilize uma janela anônima do navegador para testar a autenticação.</p>',
	'AL_HELP_PANEL_TITLE' => 'Conhecendo o painel administrativo',
	'AL_HELP_PANEL_BODY' => '<p>O ACP do Advanced Login é dividido em abas, organizadas no menu lateral:</p>
<ul><li><strong>Geral:</strong> Visão geral, Configurações e diagnóstico, Manutenção programada.</li><li><strong>Sem senha e 2FA:</strong> Passkeys (WebAuthn), Autenticação em dois fatores (TOTP), Link e código por e-mail.</li><li><strong>Login social:</strong> GitHub, Discord e Google.</li><li><strong>Registros:</strong> Auditoria de autenticação.</li><li><strong>Suporte:</strong> Ajuda (este tutorial).</li></ul>
<p>A <strong>Visão geral</strong> mostra o estado de cada método de autenticação:</p>
<ul><li><span style="color:#1E7B45"><strong>Disponível:</strong></span> o método está habilitado e todos os requisitos foram atendidos.</li><li><span style="color:#9A5B00"><strong>Bloqueado por requisitos:</strong></span> o método foi habilitado, mas algum requisito ainda não foi atendido. Abra a aba do método e confira a tabela de requisitos.</li><li><strong>Desativado:</strong> o método não foi habilitado.</li></ul>
<p>As opções são ativadas pelos botões <strong>Sim / Não</strong>. Cada aba salva apenas as suas próprias opções, por isso clique em <strong>Enviar</strong> antes de mudar de aba.</p>
<p>A aba <strong>Manutenção programada</strong> mostra quando foi a última limpeza automática. Ela remove links e códigos por e-mail expirados, limites de tentativas vencidos, etapas de login social e de Passkeys expiradas, além dos registros de auditoria e de navegadores reconhecidos que passaram do prazo de retenção. A limpeza roda pelo cron do phpBB, no máximo uma vez por hora; não há nada para configurar nela.</p>',
	'AL_HELP_HTTPS_TITLE' => 'Configurando o HTTPS e os cookies',
	'AL_HELP_HTTPS_BODY' => '<p>Alguns métodos de autenticação exigem configurações adicionais de segurança.</p>
<p>Acesse:</p>
<p><strong>ACP &gt; Geral &gt; Configuração do servidor &gt; Configurações do servidor</strong></p>
<p>Verifique os seguintes parâmetros:</p>
<ul><li>Forçar configurações de URL do servidor: Sim.</li><li>Protocolo do servidor: https://</li><li>Nome do domínio: domínio correto do fórum.</li><li>Porta do servidor: 443, quando utilizada a porta HTTPS padrão.</li><li>Caminho do script: caminho correto da instalação do phpBB.</li></ul>
<p>Em seguida, acesse:</p>
<p><strong>ACP &gt; Geral &gt; Configuração do servidor &gt; Configurações de cookies</strong></p>
<p>Verifique:</p>
<ul><li>Domínio do cookie corretamente configurado.</li><li>Caminho do cookie corretamente configurado.</li><li>Cookie seguro habilitado.</li></ul>
<p><strong><span style="color:#BF8000">Atenção:</span></strong> não habilite cookies seguros em um fórum que funciona exclusivamente por HTTP. Isso poderá causar problemas de autenticação.</p>
<p>Em localhost, alguns métodos poderão permanecer indisponíveis até que o ambiente HTTPS seja configurado.</p>',
	'AL_HELP_EMAIL_LOGIN_TITLE' => 'Login por nome de usuário ou e-mail',
	'AL_HELP_EMAIL_LOGIN_BODY' => '<p>Este é o método mais simples de configurar.</p>
<ol><li>Acesse ACP &gt; Extensões &gt; Advanced Login.</li><li>No menu lateral, abra <strong>Geral &gt; Configurações e diagnóstico</strong>.</li><li>Marque <strong>Sim</strong> em Login por e-mail.</li><li>Clique em Enviar.</li><li>Acesse a página de login do fórum.</li><li>Informe seu nome de usuário ou endereço de e-mail.</li><li>Informe sua senha normalmente.</li></ol>
<p>O nome de usuário continuará funcionando mesmo quando a autenticação por e-mail estiver habilitada.</p>
<p>Caso existam contas utilizando o mesmo endereço de e-mail, utilize o nome de usuário para evitar uma autenticação ambígua.</p>',
	'AL_HELP_MAGIC_TITLE' => 'Configurando o Magic Link',
	'AL_HELP_MAGIC_BODY' => '<p>O Magic Link permite entrar no fórum sem digitar uma senha, utilizando um link temporário enviado ao endereço de e-mail cadastrado.</p>
<p><strong>Requisitos</strong></p>
<ul><li>Provedor advancedlogin selecionado.</li><li>Envio de e-mails habilitado.</li><li>Sistema SMTP ou PHP Mail funcionando.</li><li>HTTPS configurado.</li><li>Cookies seguros habilitados.</li><li>Configurações de URL do servidor forçadas.</li></ul>
<p><strong>Configuração</strong></p>
<ol><li>Acesse ACP &gt; Extensões &gt; Advanced Login.</li><li>No menu lateral, abra <strong>Sem senha e 2FA &gt; Link e código por e-mail</strong>.</li><li>No cartão Entrar com link por e-mail, marque <strong>Sim</strong> em Habilitar Magic Link.</li><li>Configure o tempo de validade do link (5 a 30 minutos).</li><li>Clique em Enviar.</li><li>Confira a tabela de requisitos, no final da página.</li></ol>
<p><strong>Como utilizar</strong></p>
<ol><li>Acesse a página de login do fórum.</li><li>Abaixo do formulário, em <strong>Ou entre com:</strong>, clique em Entrar com link por e-mail.</li><li>Informe seu endereço de e-mail e clique em <strong>Enviar link de acesso</strong>.</li><li>Abra a mensagem recebida e clique no link.</li><li>Na página que abrir, clique em <strong>Confirmar entrada</strong>.</li></ol>
<p>Se preferir, abra <strong>Já recebi o e-mail e tenho um token</strong> e cole o token recebido. Também é possível colar o link inteiro; espaços, quebras de linha e letras maiúsculas são ignorados.</p>
<p>O link possui validade limitada e poderá ser utilizado apenas uma vez.</p>',
	'AL_HELP_OTP_TITLE' => 'Configurando o código temporário por e-mail (OTP)',
	'AL_HELP_OTP_BODY' => '<p>Este método permite entrar no fórum utilizando um código numérico temporário de seis dígitos.</p>
<p><strong>Configuração</strong></p>
<ol><li>Acesse ACP &gt; Extensões &gt; Advanced Login.</li><li>No menu lateral, abra <strong>Sem senha e 2FA &gt; Link e código por e-mail</strong>.</li><li>No cartão Entrar com código por e-mail, marque <strong>Sim</strong> em Habilitar código por e-mail.</li><li>Configure o tempo de validade do código (5 a 15 minutos).</li><li>Clique em Enviar.</li></ol>
<p><strong>Como utilizar</strong></p>
<ol><li>Acesse a página de login.</li><li>Em <strong>Ou entre com:</strong>, selecione Entrar com código por e-mail.</li><li>Informe seu endereço de e-mail e clique em <strong>Enviar código de acesso</strong>.</li><li>Verifique sua caixa de entrada.</li><li>Digite o código recebido na mesma página, que passa a mostrar somente o campo do código.</li><li>Confirme a autenticação.</li></ol>
<p>Espaços no código colado (por exemplo "123 456") são ignorados. Para receber um novo código, clique em <strong>Pedir outro código</strong>.</p>
<p>O código será invalidado após sua utilização ou expiração.</p>
<p><strong>Qual a diferença entre Magic Link e OTP?</strong></p>
<ul><li><strong>Magic Link:</strong> o usuário recebe um link temporário.</li><li><strong>OTP:</strong> o usuário recebe um código numérico temporário.</li></ul>
<p>Ambos permitem autenticação sem senha para contas elegíveis. Cada um tem seu próprio botão na tela de login e sua própria página.</p>',
	'AL_HELP_TOTP_TITLE' => 'Configurando a autenticação em dois fatores (2FA)',
	'AL_HELP_TOTP_BODY' => '<p>A autenticação em dois fatores utiliza a senha da conta e um código temporário gerado por um aplicativo autenticador.</p>
<p><strong>Preparação do servidor</strong></p>
<p>A extensão utiliza a biblioteca Sodium do PHP para proteger as chaves secretas e precisa de uma chave de criptografia de 256 bits (64 caracteres hexadecimais).</p>
<ol><li>Verifique se a extensão <strong>sodium</strong> do PHP está ativa. Em hospedagens com cPanel, normalmente ela fica em Selecionar versão do PHP &gt; Extensões. Ela precisa estar ativa na mesma versão de PHP utilizada pelo domínio do fórum.</li><li>Escolha uma das formas abaixo para definir a chave.</li></ol>
<p><strong>Opção A — pelo ACP (recomendado, sem editar arquivos)</strong></p>
<ol><li>Acesse ACP &gt; Extensões &gt; Advanced Login &gt; <strong>Sem senha e 2FA &gt; Autenticação em dois fatores (TOTP)</strong>.</li><li>No cartão <strong>Chave de criptografia TOTP</strong>, clique em <strong>Gerar e salvar chave</strong>.</li><li>Se já possuir uma chave (por exemplo, de um backup), cole-a no campo <strong>Ou cole uma chave existente</strong> e clique em <strong>Salvar chave</strong>.</li><li>Abra <strong>Exibir chave para backup</strong>, clique em <strong>Copiar</strong> e guarde a chave em local seguro.</li></ol>
<p>A chave é salva no arquivo <strong>store/advancedlogin_totp_key.php</strong>, fora do banco de dados. O arquivo é protegido: mesmo que seja aberto pelo navegador, ele não exibe a chave. Inclua esse arquivo nos seus backups.</p>
<p>Se a pasta store/ não tiver permissão de escrita, o ACP avisará. Nesse caso, utilize a Opção B ou peça à hospedagem para liberar a escrita.</p>
<p>Enquanto existirem contas com TOTP ativo ou secrets OAuth salvos pelo ACP, a chave não poderá ser substituída nem removida pelo ACP, para evitar o bloqueio dessas contas.</p>
<p><strong>Opção B — pelo config.php</strong></p>
<ol><li>Acesse <strong>Sem senha e 2FA &gt; Autenticação em dois fatores (TOTP)</strong>.</li><li>Enquanto nenhuma chave estiver configurada, o cartão <strong>Chave de criptografia TOTP</strong> exibirá, no item 2, uma linha pronta com uma chave aleatória. Clique em <strong>Copiar</strong>.</li><li>Abra o arquivo <strong>config.php</strong>, na raiz do fórum, pelo gerenciador de arquivos da hospedagem ou por FTP.</li><li>Cole a linha logo abaixo da linha <strong>$acm_type</strong> e salve o arquivo.</li><li>Recarregue a página do ACP e confira a tabela de requisitos.</li></ol>
<p>O final do config.php deverá ficar semelhante a este exemplo:</p>
<pre class="al-help-code">$acm_type = \'phpbb\\\\cache\\\\driver\\\\file\';
define(\'ADVANCEDLOGIN_TOTP_KEY\', \'SUA_CHAVE_DE_64_CARACTERES\');

@define(\'PHPBB_INSTALLED\', true);
@define(\'PHPBB_ENVIRONMENT\', \'production\');</pre>
<p><strong><span style="color:#BF0000">Atenção:</span></strong> a linha precisa começar com <strong>define(</strong> e terminar com <strong>);</strong>. Uma linha incompleta, como <strong>\'ADVANCEDLOGIN_TOTP_KEY\', \'...\';</strong>, provoca um erro "Parse error" e tira o fórum do ar até ser corrigida.</p>
<p>A cada carregamento da página, o ACP mostra uma chave diferente. Utilize apenas uma e mantenha-a.</p>
<p><strong>Opção C — pela variável de ambiente do servidor</strong></p>
<p>Caso tenha acesso ao terminal do servidor, gere a chave com:</p>
<pre class="al-help-code">php -r \'echo bin2hex(random_bytes(32)), PHP_EOL;\'</pre>
<p>Configure o resultado na variável de ambiente:</p>
<pre class="al-help-code">ADVANCEDLOGIN_TOTP_KEY</pre>
<p>Exemplos:</p>
<ul><li><strong>PHP-FPM:</strong> env[ADVANCEDLOGIN_TOTP_KEY] = sua_chave (no arquivo do pool, seguido de reinício do PHP-FPM).</li><li><strong>Apache:</strong> SetEnv ADVANCEDLOGIN_TOTP_KEY sua_chave (no VirtualHost ou no .htaccess).</li><li><strong>Nginx:</strong> fastcgi_param ADVANCEDLOGIN_TOTP_KEY sua_chave;</li></ul>
<p>Se a chave estiver definida em mais de um lugar, a ordem de prioridade é: variável de ambiente, config.php e, por último, a chave salva pelo ACP. O cartão da chave e a tabela de requisitos informam de onde ela está sendo lida.</p>
<p><strong><span style="color:#BF0000">IMPORTANTE:</span></strong></p>
<ul><li>Não publique a chave de criptografia.</li><li>Não envie a chave para outras pessoas.</li><li>Não coloque a chave em um repositório público.</li><li>Mantenha uma cópia segura da chave.</li><li>Não altere ou regenere a chave sem um procedimento adequado de recuperação ou migração.</li></ul>
<p>A perda ou alteração dessa chave impedirá a utilização das chaves TOTP já cadastradas e dos secrets OAuth salvos pelo ACP.</p>
<p><strong>Configuração pelo ACP</strong></p>
<ol><li>Acesse <strong>Sem senha e 2FA &gt; Autenticação em dois fatores (TOTP)</strong>.</li><li>Confira na tabela de requisitos: HTTPS, cookies seguros, Sodium, chave TOTP definida e formato da chave.</li><li>Marque <strong>Sim</strong> em Permitir novos cadastros TOTP.</li><li>Clique em Enviar.</li></ol>
<p><strong>Configuração pelo usuário</strong></p>
<ol><li>Acesse o Painel de Controle do Usuário (UCP).</li><li>Entre em Segurança da conta.</li><li>Selecione Autenticação em dois fatores.</li><li>Abra seu aplicativo autenticador.</li><li>Adicione uma nova conta.</li><li>Escaneie o QR Code apresentado pela extensão ou utilize a chave manual.</li><li>Informe sua senha atual.</li><li>Informe o código gerado pelo aplicativo.</li><li>Confirme a ativação.</li></ol>
<p>A partir desse momento, o login exigirá a senha e o código do autenticador.</p>
<p>O campo <strong>Código do autenticador</strong> aparece na tela de login somente enquanto os cadastros TOTP estiverem permitidos ou existir alguma conta com TOTP ativo. Usuários sem TOTP podem deixar o campo em branco.</p>
<p>O campo não é adicionado ao login rápido da página inicial do fórum. Quem tem TOTP ativo e entra por ali é levado para a página de login completa, com uma mensagem explicando o motivo, sem gastar uma das tentativas de código.</p>
<p><strong>Aplicativos compatíveis</strong></p>
<ul><li>Google Authenticator.</li><li>Microsoft Authenticator.</li><li>Authy.</li><li>Aegis Authenticator.</li><li>Outros aplicativos compatíveis com TOTP.</li></ul>',
	'AL_HELP_RECOVERY_TITLE' => 'Códigos de recuperação',
	'AL_HELP_RECOVERY_BODY' => '<p>Os códigos de recuperação são fundamentais caso você perca o acesso ao aplicativo autenticador.</p>
<ol><li>Acesse UCP &gt; Segurança da conta.</li><li>Entre em Autenticação em dois fatores.</li><li>Localize Códigos de recuperação.</li><li>Confirme as credenciais solicitadas.</li><li>Gere os códigos.</li><li>Copie ou baixe os códigos.</li><li>Guarde-os em um local seguro.</li></ol>
<p>Cada código poderá ser utilizado apenas uma vez.</p>
<p>Ao gerar novos códigos, todos os códigos anteriores serão invalidados.</p>
<p><strong>Como recuperar o acesso</strong></p>
<ol><li>Informe seu nome de usuário ou e-mail.</li><li>Informe sua senha.</li><li>No campo do autenticador, informe um código de recuperação.</li><li>Efetue o login.</li></ol>
<p>Caso precise desativar o autenticador antigo, utilize as opções disponíveis no UCP. Poderá ser necessário outro código de recuperação válido.</p>
<p><strong><span style="color:#BF8000">Recomendação:</span></strong> não armazene seus códigos de recuperação no mesmo dispositivo utilizado como único autenticador.</p>',
	'AL_HELP_SECRETS_TITLE' => 'Login social: onde guardar o Client Secret',
	'AL_HELP_SECRETS_BODY' => '<p>Os provedores Google, GitHub e Discord utilizam dois dados:</p>
<ul><li><strong>Client ID:</strong> identificador público da aplicação. É informado no campo Client ID do ACP.</li><li><strong>Client Secret:</strong> senha da aplicação. Nunca deve ser colocado no campo Client ID.</li></ul>
<p>O Client Secret pode ser guardado de uma das duas formas, explicadas também logo abaixo do campo no ACP:</p>
<ol><li><strong>Pelo campo do ACP:</strong> cole o secret no campo Client secret e clique em Enviar. Ele será salvo criptografado no banco de dados. Esta opção requer a chave TOTP configurada (seção 8), que pode ser gerada pelo próprio ACP. Depois de salvo, o campo volta a aparecer vazio. Deixe-o em branco para manter o valor, digite outro para trocar ou marque Remover secret salvo.</li><li><strong>Pelo config.php:</strong> adicione a linha correspondente ao provedor, abaixo da chave TOTP: <pre class="al-help-code">define(\'ADVANCEDLOGIN_GOOGLE_SECRET\', \'seu secret\');
define(\'ADVANCEDLOGIN_GITHUB_SECRET\', \'seu secret\');
define(\'ADVANCEDLOGIN_DISCORD_SECRET\', \'seu secret\');</pre></li></ol>
<p>Também é possível utilizar variáveis de ambiente do servidor com esses mesmos nomes.</p>
<p>Se o secret estiver definido em mais de um lugar, a ordem de prioridade é: variável de ambiente, config.php e, por último, ACP. O indicador ao lado de <strong>Client secret</strong> mostra qual está em uso: ambiente do servidor, config.php ou salvo aqui (criptografado).</p>
<p>A <strong>Redirect URI</strong> de cada provedor aparece no final da aba correspondente, com um botão <strong>Copiar</strong>. Ela deve ser cadastrada exatamente como apresentada.</p>
<p><strong><span style="color:#BF8000">Atenção:</span></strong> se um secret for exposto (por exemplo, em uma captura de tela), gere um novo no site do provedor e substitua o antigo.</p>',
	'AL_HELP_GOOGLE_TITLE' => 'Configurando a autenticação Google',
	'AL_HELP_GOOGLE_BODY' => '<ol><li>Acesse <a href="https://console.cloud.google.com/" target="_blank" rel="noopener">Google Cloud Console</a>.</li><li>Crie ou selecione um projeto.</li><li>Configure a tela de consentimento OAuth.</li><li>Crie um cliente OAuth do tipo Aplicativo da Web.</li><li>No ACP, abra <strong>Login social &gt; Google</strong> e copie a Redirect URI.</li><li>Cadastre essa URI em URIs de redirecionamento autorizados.</li><li>Copie o Client ID e informe-o no campo Client ID do ACP.</li><li>Guarde o Client Secret no campo do ACP ou no config.php (seção 10).</li><li>Marque <strong>Sim</strong> em Habilitar autenticação Google.</li><li>Clique em Enviar.</li></ol>
<p>Caso a aplicação Google esteja em modo de testes, poderá ser necessário cadastrar os usuários autorizados a utilizá-la.</p>',
	'AL_HELP_GITHUB_TITLE' => 'Configurando a autenticação GitHub',
	'AL_HELP_GITHUB_BODY' => '<ol><li>Acesse sua conta GitHub.</li><li>Acesse <a href="https://github.com/settings/developers" target="_blank" rel="noopener">Developer Settings</a>.</li><li>Entre em OAuth Apps.</li><li>Crie um novo OAuth App.</li><li>Informe o nome da aplicação.</li><li>Em Homepage URL, informe o endereço do fórum com <strong>https://</strong>.</li><li>No ACP, abra <strong>Login social &gt; GitHub</strong> e copie a Redirect URI.</li><li>Informe essa URI em Authorization callback URL.</li><li>Registre a aplicação.</li><li>Copie o Client ID (o valor exibido em "Client ID", no topo da página do aplicativo) e informe-o no campo Client ID do ACP.</li><li>Clique em Generate a new client secret e guarde o secret no campo do ACP ou no config.php (seção 10).</li><li>Marque <strong>Sim</strong> em Habilitar autenticação GitHub.</li><li>Clique em Enviar.</li></ol>',
	'AL_HELP_DISCORD_TITLE' => 'Configurando a autenticação Discord',
	'AL_HELP_DISCORD_BODY' => '<ol><li>Acesse <a href="https://discord.com/developers/applications" target="_blank" rel="noopener">Discord Developer Portal</a>.</li><li>Crie uma nova aplicação.</li><li>Acesse a área OAuth2.</li><li>No ACP, abra <strong>Login social &gt; Discord</strong> e copie a Redirect URI.</li><li>Cadastre essa URI em Redirects.</li><li>Copie o Client ID e informe-o no campo Client ID do ACP.</li><li>Obtenha o Client Secret e guarde-o no campo do ACP ou no config.php (seção 10).</li><li>Marque <strong>Sim</strong> em Habilitar autenticação Discord.</li><li>Clique em Enviar.</li></ol>
<p>Não é necessário criar um bot Discord exclusivamente para utilizar esse método de autenticação.</p>',
	'AL_HELP_LINKING_TITLE' => 'Vinculando contas externas',
	'AL_HELP_LINKING_BODY' => '<p>Por segurança, a extensão não vincula automaticamente uma conta externa apenas porque o endereço de e-mail coincide com uma conta do fórum.</p>
<p>O usuário deverá realizar a vinculação explicitamente.</p>
<ol><li>Entre normalmente na sua conta do fórum.</li><li>Acesse o UCP.</li><li>Entre em Segurança da conta.</li><li>Selecione Contas vinculadas.</li><li>Escolha Google, GitHub ou Discord.</li><li>Confirme sua senha.</li><li>Autorize a conexão com o provedor escolhido.</li><li>Confirme o estado da vinculação.</li></ol>
<p>Após concluir a vinculação, o botão do respectivo provedor poderá ser utilizado na página de login, em <strong>Ou entre com:</strong>.</p>
<p><strong><span style="color:#BF8000">Contas que não podem utilizar o login social:</span></strong> contas com autenticação em dois fatores ativa e contas com permissões de administração ou moderação (incluindo o fundador). Essas contas continuam entrando com usuário e senha. Para testar, utilize uma conta comum do grupo Usuários registrados.</p>',
	'AL_HELP_SESSIONS_TITLE' => 'Gerenciamento de sessões',
	'AL_HELP_SESSIONS_BODY' => '<p>Acesse:</p>
<p><strong>UCP &gt; Segurança da conta &gt; Sessões ativas</strong></p>
<p>Nesta área será possível:</p>
<ul><li>Identificar a sessão atual.</li><li>Visualizar outras sessões.</li><li>Consultar informações sobre navegador e IP.</li><li>Consultar a última atividade.</li><li>Encerrar uma sessão remota.</li><li>Encerrar todas as outras sessões.</li></ul>
<p>Ao encerrar sessões remotas, as chaves de login automático da conta também serão revogadas.</p>
<p>A sessão atual será preservada.</p>',
	'AL_HELP_DEVICES_TITLE' => 'Reconhecimento de navegadores',
	'AL_HELP_DEVICES_BODY' => '<p>O administrador deverá habilitar o reconhecimento de navegadores em <strong>ACP &gt; Advanced Login &gt; Geral &gt; Configurações e diagnóstico</strong>, no cartão Reconhecimento de navegadores, onde também define por quantos dias os registros serão mantidos.</p>
<p>O usuário poderá consultar os registros em:</p>
<p><strong>UCP &gt; Segurança da conta &gt; Navegadores reconhecidos</strong></p>
<p>A extensão utiliza identificadores aleatórios para reconhecer navegadores utilizados em visitas autenticadas.</p>
<ul><li>Data do primeiro reconhecimento.</li><li>Data da última atividade registrada.</li><li>Identificação do navegador atual.</li><li>Remoção individual dos registros.</li></ul>
<p>O reconhecimento não substitui a autenticação e não dispensa o segundo fator.</p>
<p>A remoção de um navegador reconhecido não encerra automaticamente suas sessões.</p>',
	'AL_HELP_ALERTS_TITLE' => 'Configurando os alertas de segurança',
	'AL_HELP_ALERTS_BODY' => '<p><strong>Pelo administrador</strong></p>
<ol><li>Acesse ACP &gt; Extensões &gt; Advanced Login.</li><li>Abra <strong>Geral &gt; Configurações e diagnóstico</strong>.</li><li>No cartão Alertas de segurança, marque <strong>Sim</strong>.</li><li>Clique em Enviar.</li></ol>
<p><strong>Pelo usuário</strong></p>
<ol><li>Acesse UCP &gt; Segurança da conta.</li><li>Entre em Alertas de segurança.</li><li>Selecione os eventos sobre os quais deseja receber notificações.</li><li>Salve as preferências.</li></ol>
<p>Os alertas dependem do funcionamento do sistema de e-mails do phpBB.</p>
<p>As notificações de reconhecimento de navegadores também dependem da ativação desse recurso.</p>',
	'AL_HELP_AUDIT_TITLE' => 'Configurando a auditoria de autenticação',
	'AL_HELP_AUDIT_BODY' => '<ol><li>Acesse ACP &gt; Extensões &gt; Advanced Login.</li><li>No menu lateral, abra <strong>Registros &gt; Auditoria de autenticação</strong>.</li><li>Marque <strong>Sim</strong> em Habilitar auditoria.</li><li>Decida se deseja armazenar IP e informações do navegador.</li><li>Configure a retenção dos registros (1 a 365 dias).</li><li>Clique em Enviar.</li></ol>
<p>O administrador poderá utilizar os filtros por resultado e por método (incluindo login por Passkey) para acompanhar as tentativas de autenticação.</p>
<p>A auditoria não armazena senhas, códigos temporários ou chaves secretas.</p>
<p>Os resultados apresentados correspondem às etapas de validação realizadas pela extensão e nem sempre representam a confirmação de criação de uma sessão.</p>',
	'AL_HELP_PASSKEYS_TITLE' => 'Passkeys (WebAuthn)',
	'AL_HELP_PASSKEYS_BODY' => '<p>As Passkeys representam uma alternativa moderna aos métodos tradicionais de autenticação.</p>
<p>A tecnologia permite utilizar os mecanismos de segurança do próprio dispositivo, como impressão digital, reconhecimento facial, PIN ou uma chave física, para entrar no fórum sem digitar usuário nem senha.</p>
<p><strong>Requisitos</strong></p>
<ul><li>PHP 8.0 ou superior.</li><li>OpenSSL disponível.</li><li>HTTPS.</li><li>Cookies seguros.</li><li>Domínio corretamente configurado (não funciona com endereço IP).</li><li>Navegador compatível com WebAuthn.</li><li>Biblioteca WebAuthn inicializada corretamente.</li></ul>
<p><strong>Configuração pelo administrador</strong></p>
<ol><li>Acesse ACP &gt; Extensões &gt; Advanced Login.</li><li>No menu lateral, abra <strong>Sem senha e 2FA &gt; Passkeys (WebAuthn)</strong>.</li><li>Confira a tabela de requisitos.</li><li>Marque <strong>Sim</strong> em Permitir novos cadastros de Passkeys.</li><li>Marque <strong>Sim</strong> em Permitir login com Passkeys.</li><li>Clique em Enviar.</li></ol>
<p>As duas opções são independentes. É possível liberar primeiro apenas o cadastro, para que os usuários registrem suas chaves, e habilitar o login depois. Nesse caso, a Visão geral mostra o método como <strong>Somente cadastro</strong>.</p>
<p><strong>Cadastro pelo usuário</strong></p>
<ol><li>Acesse o UCP.</li><li>Entre em Segurança da conta.</li><li>Selecione Chaves de acesso (Passkeys).</li><li>No painel <strong>Cadastrar nova chave de acesso</strong>, dê um nome para a chave (por exemplo "Celular" ou "Notebook do trabalho"; até 60 caracteres: letras, inclusive acentuadas, números, espaços, ponto, sublinhado ou hífen).</li><li>Informe sua senha atual do fórum e clique em <strong>Continuar</strong>.</li><li>Na caixa destacada que aparece, clique em <strong>Criar chave de acesso</strong>.</li><li>Confirme no dispositivo (digital, rosto, PIN ou chave de segurança).</li></ol>
<p>A senha e o nome são verificados antes de o dispositivo criar a chave. Assim, uma senha digitada errado não deixa uma chave "órfã" no dispositivo.</p>
<p>O usuário poderá cadastrar até dez credenciais. Cada chave aparece em uma linha, com o nome, a data de criação e o último uso. O botão <strong>Remover</strong> pede a senha somente depois de clicado.</p>
<p>Em navegadores compatíveis com a WebAuthn Signal API (Chrome e Edge 132 ou superior), chaves removidas ou desconhecidas pelo fórum também deixam de aparecer no gerenciador de senhas do navegador.</p>
<p><strong>Como entrar com uma Passkey</strong></p>
<ol><li>Acesse a página de login do fórum.</li><li>Em <strong>Ou entre com:</strong>, clique em <strong>Entrar com chave de acesso (Passkey)</strong>.</li><li>Se desejar, marque Lembrar de mim.</li><li>Clique em <strong>Usar chave de acesso</strong>.</li><li>Escolha a chave oferecida pelo navegador e confirme no dispositivo (digital, rosto, PIN ou chave física).</li></ol>
<p>Não é necessário informar o nome de usuário: o navegador apresenta as chaves cadastradas para o fórum.</p>
<p><strong><span style="color:#BF8000">Atenção:</span></strong></p>
<ul><li>O login por Passkeys está disponível em caráter experimental. Mantenha sempre a senha da conta como forma alternativa de acesso.</li><li>Contas com autenticação em dois fatores ativa e contas com permissões de administração ou moderação não podem utilizar Passkeys.</li><li>As credenciais ficam associadas ao domínio utilizado durante o cadastro. Uma credencial cadastrada em um domínio de testes não funcionará em outro domínio.</li></ul>',
	'AL_HELP_TROUBLESHOOTING_TITLE' => 'Solução de problemas',
	'AL_HELP_TROUBLESHOOTING_BODY' => '<p><strong>Um método aparece como "Bloqueado por requisitos"</strong></p>
<p>Abra a aba do método no ACP e confira a tabela de requisitos. Os itens marcados como <strong>Não atendido</strong> indicam o que precisa ser ajustado.</p>
<p><strong>Magic Link ou OTP aparece como indisponível</strong></p>
<p>Verifique:</p>
<ul><li>Se o provedor advancedlogin está selecionado.</li><li>Se o envio de e-mails está habilitado.</li><li>Se o HTTPS está corretamente configurado.</li><li>Se os cookies seguros estão habilitados.</li><li>Se as configurações de URL do servidor estão sendo forçadas.</li><li>Se a chave interna de segurança está disponível.</li><li>Se o fórum está habilitado.</li><li>Se o método de autenticação está habilitado.</li></ul>
<p><strong>Não recebo os e-mails</strong></p>
<ul><li>Verifique as configurações SMTP ou PHP Mail.</li><li>Verifique a pasta de spam.</li><li>Verifique o endereço de e-mail cadastrado.</li><li>Verifique os registros de erros do phpBB.</li><li>Verifique a fila de mensagens.</li><li>Confira os limites de solicitações.</li></ul>
<p>O diagnóstico da extensão verifica as configurações, mas não garante a entrega efetiva de mensagens pelo servidor de e-mail.</p>
<p><strong>O provedor OAuth aparece como indisponível</strong></p>
<ul><li>Confira se o campo Client ID contém o Client ID, e não o Client Secret.</li><li>Confira o indicador ao lado de Client secret. Se mostrar "não definido", o secret não foi salvo no ACP nem encontrado no config.php.</li><li>Verifique a disponibilidade da biblioteca cURL.</li><li>Verifique as configurações HTTPS e de cookies seguros.</li></ul>
<p><strong>Erro de redirecionamento OAuth</strong></p>
<ul><li>Confira se a Redirect URI cadastrada no provedor é exatamente igual à exibida no ACP.</li><li>Confira o Client ID e o Client Secret.</li><li>Verifique se o endereço do fórum utiliza https://.</li></ul>
<p><strong>O vínculo com Google, GitHub ou Discord falha após informar a senha</strong></p>
<p>Verifique se a conta não possui autenticação em dois fatores ativa nem permissões de administração ou moderação. Teste com uma conta comum.</p>
<p><strong>O secret salvo no ACP aparece como "não pode ser lido"</strong></p>
<p>A chave TOTP foi alterada ou removida (no config.php, no ambiente do servidor ou no arquivo store/advancedlogin_totp_key.php). Restaure a chave anterior a partir do backup ou informe o secret novamente no campo do ACP.</p>
<p><strong>Não consigo cadastrar o autenticador TOTP</strong></p>
<ul><li>Verifique a disponibilidade da biblioteca Sodium.</li><li>Verifique se a chave TOTP está definida e possui 64 caracteres hexadecimais (tabela de requisitos do ACP).</li><li>Verifique se os novos cadastros estão habilitados.</li><li>Confira a sincronização de horário do dispositivo e do servidor.</li><li>Inicie novamente o cadastro caso a solicitação tenha expirado.</li></ul>
<p><strong>O fórum exibe "Parse error" no config.php</strong></p>
<p>A linha adicionada ao config.php está incompleta. Ela deve ter exatamente o formato:</p>
<pre class="al-help-code">define(\'ADVANCEDLOGIN_TOTP_KEY\', \'SUA_CHAVE\');</pre>
<p>Corrija a linha pelo gerenciador de arquivos ou por FTP. Se preferir, remova-a temporariamente para que o fórum volte a funcionar.</p>
<p><strong>O campo "Código do autenticador" aparece no login sem que eu utilize TOTP</strong></p>
<p>O campo é exibido enquanto os cadastros TOTP estiverem permitidos ou enquanto existir alguma conta com TOTP ativo. Desative o cadastro no ACP e remova o TOTP das contas de teste. Após limpar o cache, o campo deixará de aparecer em até cinco minutos.</p>
<p><strong>Não consigo cadastrar uma Passkey</strong></p>
<ul><li>Verifique a versão do PHP.</li><li>Verifique a disponibilidade do OpenSSL.</li><li>Confira a tabela de requisitos da aba Passkeys.</li><li>Verifique o HTTPS e os cookies seguros.</li><li>Confira se o cadastro está habilitado.</li><li>Utilize um navegador compatível.</li><li>Verifique se a conta não possui TOTP ativo nem permissões de administração ou moderação.</li><li>Leia a mensagem exibida: ela indica se a senha está incorreta, se o nome é inválido, se houve tentativas demais (aguarde 5 minutos) ou se o cadastro expirou ou foi iniciado em outra aba.</li><li>Se o navegador não criar a chave, a confirmação pode ter sido cancelada, o tempo pode ter acabado ou o dispositivo já tem uma chave desta conta neste fórum.</li></ul>
<p><strong>Não consigo entrar com uma Passkey</strong></p>
<ul><li>Confira se a opção Permitir login com Passkeys está marcada como Sim e se o método aparece como Disponível na Visão geral.</li><li>Verifique se a credencial foi cadastrada no mesmo domínio que está sendo utilizado agora.</li><li>Verifique se a credencial ainda aparece em UCP &gt; Segurança da conta &gt; Chaves de acesso (Passkeys).</li><li>Recarregue a página de login e tente novamente: cada tentativa vale por cinco minutos.</li><li>Após muitas tentativas seguidas, aguarde alguns minutos.</li><li>Se a mensagem disser que a chave não está cadastrada neste fórum, o cadastro não foi concluído ou a chave foi removida no UCP. Entre com a senha, cadastre uma nova chave e apague a antiga no gerenciador de senhas do navegador.</li><li>Contas de administradores, moderadores ou com verificação em duas etapas sempre entram com a senha.</li></ul>',
	'AL_HELP_UPDATING_TITLE' => 'Atualizando a extensão',
	'AL_HELP_UPDATING_BODY' => '<p>Antes de realizar uma atualização, faça um backup dos arquivos e do banco de dados.</p>
<ol><li>Mantenha uma sessão administrativa aberta.</li><li>Retorne temporariamente ao provedor de autenticação Db.</li><li>Desabilite a extensão.</li><li>Substitua os arquivos pela nova versão.</li><li>Habilite novamente a extensão.</li><li>Aguarde a execução das migrations.</li><li>Selecione novamente o provedor advancedlogin.</li><li>Limpe o cache do phpBB.</li><li>Realize os testes de autenticação.</li></ol>
<p><strong><span style="color:#BF0000">Não utilize a opção Excluir dados durante uma atualização.</span></strong></p>
<p>A exclusão dos dados poderá remover configurações, credenciais e registros associados à extensão.</p>
<p><strong><span style="color:#BF8000">Não esqueça de desabilitar e habilitar novamente:</span></strong> as migrations, que criam as novas opções e tabelas, só são executadas nesse momento. Substituir os arquivos com a extensão habilitada pode deixar opções faltando ou nomes de menu incorretos no ACP.</p>
<p>Caso existam contas protegidas por TOTP, considere realizar a manutenção em um ambiente de acesso restrito, pois a troca temporária do provedor poderá desativar essa proteção.</p>',
	'AL_HELP_SECURITY_TITLE' => 'Recomendações finais de segurança',
	'AL_HELP_SECURITY_BODY' => '<ul><li>Realize os primeiros testes em localhost ou em um fórum de desenvolvimento.</li><li>Habilite os métodos de autenticação gradualmente.</li><li>Teste inicialmente com uma conta comum.</li><li>Não utilize sua conta de fundador como primeira conta de teste.</li><li>Mantenha backups atualizados, incluindo o arquivo store/advancedlogin_totp_key.php quando a chave TOTP for gerada pelo ACP.</li><li>Proteja as chaves de criptografia e os segredos OAuth.</li><li>Não publique capturas de tela com o Client Secret, a chave TOTP ou o conteúdo do config.php.</li><li>Guarde os códigos de recuperação em local seguro.</li><li>Utilize HTTPS com certificado válido.</li><li>Mantenha o PHP e o phpBB atualizados.</li><li>Verifique regularmente os registros de auditoria.</li><li>Não disponibilize métodos experimentais em produção sem testes adequados.</li></ul>',
]);
