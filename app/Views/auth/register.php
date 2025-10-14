<section class="card">
    <h2><?= htmlspecialchars($title ?? 'Criar conta', ENT_QUOTES, 'UTF-8'); ?></h2>
    <p>Selecione o tipo de cadastro e preencha os campos solicitados para iniciar o uso da plataforma.</p>

    <?php if (!empty($message)): ?>
        <p class="badge success" style="display:inline-block; margin-bottom:1rem;"><?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8'); ?></p>
    <?php endif; ?>

    <form method="post" action="/cadastro" id="register-form">
        <label for="tipo_pessoa">Tipo de cadastro</label>
        <select name="tipo_pessoa" id="tipo_pessoa" required>
            <option value="">Selecione</option>
            <option value="pf">Pessoa Física</option>
            <option value="pj">Pessoa Jurídica</option>
        </select>

        <div id="cadastro-pf" class="cadastro-tipo" style="display:none;">
            <div class="field-group two">
                <div>
                    <label for="nome">Nome completo</label>
                    <input type="text" name="nome" id="nome" autocomplete="name">
                </div>
                <div>
                    <label for="cpf">CPF</label>
                    <input type="text" name="cpf" id="cpf" placeholder="000.000.000-00">
                </div>
            </div>
            <div class="field-group two">
                <div>
                    <label for="email_pf">E-mail</label>
                    <input type="email" name="email" id="email_pf" placeholder="seuemail@empresa.com">
                </div>
                <div>
                    <label for="senha">Senha</label>
                    <input type="password" name="senha" id="senha" minlength="6">
                </div>
            </div>
        </div>

        <div id="cadastro-pj" class="cadastro-tipo" style="display:none;">
            <div class="field-group two">
                <div>
                    <label for="razao_social">Razão social</label>
                    <input type="text" name="razao_social" id="razao_social">
                </div>
                <div>
                    <label for="cnpj">CNPJ</label>
                    <input type="text" name="cnpj" id="cnpj" placeholder="00.000.000/0000-00">
                </div>
            </div>
            <div class="field-group two">
                <div>
                    <label for="email_pj">E-mail</label>
                    <input type="email" name="email" id="email_pj" placeholder="contato@empresa.com">
                </div>
                <div>
                    <label for="telefone">Telefone</label>
                    <input type="tel" name="telefone" id="telefone" placeholder="(00) 0000-0000">
                </div>
            </div>
        </div>

        <button type="submit">Concluir cadastro</button>
    </form>
</section>

<script>
    const tipoPessoaSelect = document.getElementById('tipo_pessoa');
    const blocos = document.querySelectorAll('.cadastro-tipo');

    function atualizarBlocos() {
        blocos.forEach(bloco => {
            const ativo = bloco.id === `cadastro-${tipoPessoaSelect.value}`;
            bloco.style.display = ativo ? 'block' : 'none';
            bloco.querySelectorAll('input, select').forEach(campo => {
                campo.disabled = !ativo;
            });
        });
    }

    tipoPessoaSelect?.addEventListener('change', atualizarBlocos);
    atualizarBlocos();

    document.getElementById('register-form')?.addEventListener('submit', async function (event) {
        event.preventDefault();
        const form = event.currentTarget;
        const formData = new FormData(form);
        const response = await fetch(form.action, {
            method: 'POST',
            body: formData,
            headers: { 'Accept': 'application/json' }
        });
        if (!response.ok) {
            alert('Não foi possível concluir o cadastro.');
            return;
        }

        const result = await response.json();
        alert(result.message ?? 'Cadastro realizado.');
        form.reset();
        tipoPessoaSelect.value = '';
        atualizarBlocos();
        blocos.forEach(bloco => {
            bloco.style.display = 'none';
            bloco.querySelectorAll('input, select').forEach(campo => campo.disabled = true);
        });
    });
</script>
