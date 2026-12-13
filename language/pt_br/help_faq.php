<?php
/**
 * @copyright (c) Mundo phpBB
 * @license GPL-2.0-only
 * Advanced Login — board FAQ block (faq.php).
 */
if (!defined('IN_PHPBB'))
{
	exit;
}
$lang = array_merge($lang ?? [], [
	'AL_FAQ_BLOCK' => 'Login e segurança da conta',
	'AL_FAQ_EMAIL_LOGIN_QUESTION' => 'Posso entrar com meu e-mail em vez do nome de usuário?',
	'AL_FAQ_EMAIL_LOGIN_ANSWER' => 'Sim. Na página de login, digite seu nome de usuário <strong>ou</strong> o e-mail cadastrado e a sua senha normalmente. Se mais de uma conta usar o mesmo e-mail, entre pelo nome de usuário.',
	'AL_FAQ_MAGIC_QUESTION' => 'Como entro com um link enviado por e-mail?',
	'AL_FAQ_MAGIC_ANSWER' => 'Na página de login, em <strong>Ou entre com:</strong>, clique em <strong>Entrar com link por e-mail</strong>, informe seu e-mail e clique em <strong>Enviar link de acesso</strong>. Abra a mensagem, clique no link e confirme a entrada. O link vale por poucos minutos e só pode ser usado uma vez. Se preferir, cole o token ou o link inteiro em <strong>Já recebi o e-mail e tenho um token</strong>.',
	'AL_FAQ_OTP_QUESTION' => 'Como entro com um código enviado por e-mail?',
	'AL_FAQ_OTP_ANSWER' => 'Na página de login, em <strong>Ou entre com:</strong>, clique em <strong>Entrar com código por e-mail</strong>, informe seu e-mail e clique em <strong>Enviar código de acesso</strong>. Mantenha a página aberta e digite o código de seis dígitos que chegou por e-mail. Se não receber, use <strong>Pedir outro código</strong>.',
	'AL_FAQ_TOTP_QUESTION' => 'Como ativo a autenticação em dois fatores?',
	'AL_FAQ_TOTP_ANSWER' => 'Acesse <strong>Painel de controle do usuário > Segurança da conta > Autenticação em dois fatores</strong>. Escaneie o QR Code com um aplicativo autenticador (Google Authenticator, Microsoft Authenticator, Authy, Aegis ou outro compatível), informe sua senha atual e o código gerado pelo aplicativo. Depois disso, o login pedirá a senha e o código. Gere também os códigos de recuperação e guarde-os em local seguro.',
	'AL_FAQ_RECOVERY_QUESTION' => 'Perdi o celular com o autenticador. Como entro?',
	'AL_FAQ_RECOVERY_ANSWER' => 'Entre normalmente com seu usuário ou e-mail e sua senha e, no campo do autenticador, digite um dos seus <strong>códigos de recuperação</strong>. Cada código funciona uma única vez. Depois de entrar, desative o autenticador antigo e configure um novo no Painel de controle do usuário. Se você não tiver códigos de recuperação, fale com a administração do fórum.',
	'AL_FAQ_PASSKEYS_QUESTION' => 'O que são chaves de acesso (Passkeys) e como uso?',
	'AL_FAQ_PASSKEYS_ANSWER' => 'Uma chave de acesso permite entrar no fórum com a segurança do próprio dispositivo (digital, reconhecimento facial, PIN ou chave física), sem digitar usuário nem senha. Para cadastrar, acesse <strong>Painel de controle do usuário > Segurança da conta > Chaves de acesso (Passkeys)</strong>, dê um nome à chave, informe sua senha, clique em <strong>Continuar</strong> e depois em <strong>Criar chave de acesso</strong>. Para entrar, use <strong>Entrar com chave de acesso (Passkey)</strong> na página de login. Mantenha sempre sua senha: as chaves de acesso ainda são um recurso experimental.',
	'AL_FAQ_SOCIAL_QUESTION' => 'Como entro com Google, GitHub ou Discord?',
	'AL_FAQ_SOCIAL_ANSWER' => 'Primeiro vincule a conta externa à sua conta do fórum: entre normalmente, acesse <strong>Painel de controle do usuário > Segurança da conta > Contas vinculadas</strong>, escolha o serviço, confirme sua senha e autorize a conexão. Depois disso, o botão do serviço passa a funcionar na página de login. Por segurança, o fórum nunca vincula contas automaticamente só porque o e-mail é o mesmo.',
	'AL_FAQ_SESSIONS_QUESTION' => 'Como encerro minha sessão em outro computador ou celular?',
	'AL_FAQ_SESSIONS_ANSWER' => 'Acesse <strong>Painel de controle do usuário > Segurança da conta > Sessões ativas</strong>. Lá aparecem os navegadores conectados à sua conta, com a última atividade. Você pode encerrar uma sessão específica ou todas as outras de uma vez; a sessão que você está usando é mantida.',
	'AL_FAQ_DEVICES_QUESTION' => 'O que são navegadores reconhecidos?',
	'AL_FAQ_DEVICES_ANSWER' => 'O fórum pode lembrar os navegadores em que você já entrou, para avisar quando um navegador novo for usado. A lista fica em <strong>Painel de controle do usuário > Segurança da conta > Navegadores reconhecidos</strong>, onde você pode remover registros. Isso não substitui a senha nem o segundo fator.',
	'AL_FAQ_ALERTS_QUESTION' => 'Como recebo avisos por e-mail sobre a segurança da minha conta?',
	'AL_FAQ_ALERTS_ANSWER' => 'Acesse <strong>Painel de controle do usuário > Segurança da conta > Alertas de segurança</strong> e escolha os eventos sobre os quais deseja receber um e-mail, como a ativação da autenticação em dois fatores ou o uso de um código de recuperação.',
	'AL_FAQ_RESTRICTED_QUESTION' => 'Por que não consigo usar o login social ou uma chave de acesso?',
	'AL_FAQ_RESTRICTED_ANSWER' => 'Contas com autenticação em dois fatores ativa e contas de administradores e moderadores entram sempre com usuário e senha, para manter a proteção mais forte. Nas demais contas, verifique se o método está disponível na página de login e, no caso do login social, se a conta externa foi vinculada.',
]);
