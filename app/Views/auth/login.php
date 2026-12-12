<?php use App\Core\Icon; ?>
<main class="main-login">
    <div class="login-box">
        <div class="grid-5-5 login-box-bs shadow bg-branco">
            <div class="bg-login-left"></div>
            <div class="p-8">
                <form class="form-login" method="post" action="/login">
                    <div class="txt-center">
                        <div class="img-login">
                            <a href="/" title="Voltar para a página inicial">
                                <img src="/assets/images/indice.png" alt="Gestão Inteligente">
                            </a>
                        </div>
                        <div>
                            <h4 class="f-s-5" style="color: rgba(75,75,75,1);">Bem-vindo novamente!</h4>
                        </div>
                    </div>
                    <div class="p-relative">
                        <label for="email" class="login-label input-label"><?= Icon::svg('envelope'); ?></label>
                        <input type="email" id="email" class="login-input" name="email" placeholder="Seu e-mail" required autocomplete="email">
                    </div>
                    <div class="p-relative">
                        <label for="senha" class="login-label input-label"><?= Icon::svg('key'); ?></label>
                        <input type="password" id="senha" class="login-input" name="senha" placeholder="Sua senha" required autocomplete="current-password">
                    </div>
                    <div class="p-8">
                        <input type="checkbox" id="lembrar" name="lembrar">
                        <label for="lembrar" class="login-label f-s-4">Lembrar-me</label>
                    </div>
                    <div class="p-8">
                        <button type="submit" class="btn btn-login">Entrar</button>
                    </div>
                    <div class="txt-center p-4">
                        <a href="/esqueci-senha" title="Esqueci a senha">Esqueceu a senha?</a>
                    </div>
                    <div class="txt-center p-4">
                        <a href="/cadastro" title="Criar conta" class="f-w-6">Ainda não é nosso cliente?<br>Aproveite agora.</a>
                    </div>
                    <div class="gein-hint" style="margin-top: 0.75rem; text-align:left; font-size:0.8rem;">
                        <strong>Acessos Demo:</strong><br>
                        Admin Plataforma: <code>admin@gestaointeligente.com</code> / <code>admin123</code><br>
                        Dono do Comércio: <code>dono@gestaointeligente.com</code> / <code>dono123</code><br>
                        Funcionário: <code>mariana@gestaointeligente.com</code> / <code>operador123</code>
                    </div>
                </form>
            </div>
        </div>
    </div>
</main>
