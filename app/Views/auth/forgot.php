<section class="card">
    <h2><?= htmlspecialchars($title ?? 'Esqueci minha senha', ENT_QUOTES, 'UTF-8'); ?></h2>
    <p>Informe o e-mail cadastrado para receber o link de redefinição de senha.</p>
    <?php if (!empty($message)): ?>
        <p class="badge success" style="display:inline-block; margin-bottom:1rem;"><?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8'); ?></p>
    <?php endif; ?>
    <form method="post" action="/esqueci-senha" id="forgot-password-form">
        <label for="email">E-mail</label>
        <input type="email" name="email" id="email" placeholder="seuemail@empresa.com" required>
        <button type="submit">Enviar link de recuperação</button>
    </form>
</section>

<script>
    document.getElementById('forgot-password-form')?.addEventListener('submit', async function (event) {
        event.preventDefault();
        const form = event.currentTarget;
        const formData = new FormData(form);
        const response = await fetch(form.action, {
            method: 'POST',
            body: formData,
            headers: { 'Accept': 'application/json' }
        });
        if (!response.ok) {
            alert('Não foi possível registrar a solicitação.');
            return;
        }
        const result = await response.json();
        alert(result.message ?? 'Solicitação registrada.');
        form.reset();
    });
</script>
