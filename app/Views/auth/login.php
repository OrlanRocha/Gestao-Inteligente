<section class="card" style="max-width: 480px; margin: 1rem auto;">
    <h2>Entrar no Gestão Inteligente</h2>
    <p class="muted">Acesse o painel administrativo, PDV, estoque, ponto e clientes.</p>

    <form method="post" action="/login" class="stack">
        <div>
            <label for="email">E-mail</label>
            <input type="email" id="email" name="email" placeholder="admin@gestaointeligente.com" required autocomplete="email">
        </div>
        <div>
            <label for="senha">Senha</label>
            <input type="password" id="senha" name="senha" placeholder="Sua senha" required autocomplete="current-password">
        </div>
        <button type="submit">Entrar</button>
    </form>

    <div style="display:flex; justify-content:space-between; margin-top:1.25rem; font-size:0.9rem;">
        <a href="/esqueci-senha">Esqueci minha senha</a>
        <a href="/cadastro">Criar nova conta</a>
    </div>

    <div class="hint-box" style="margin-top: 1.5rem;">
        <strong>Acesso de demonstração:</strong><br>
        E-mail: <code>admin@gestaointeligente.com</code><br>
        Senha: <code>admin123</code>
    </div>
</section>
