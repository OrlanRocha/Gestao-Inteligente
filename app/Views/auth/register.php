<section class="card" style="max-width: 680px; margin: 0 auto;">
    <h2><?= htmlspecialchars($title ?? 'Criar conta', ENT_QUOTES, 'UTF-8'); ?></h2>
    <p class="muted">Selecione o tipo de cadastro e preencha os campos solicitados para iniciar o uso da plataforma.</p>

    <form method="post" action="/cadastro" id="register-form" class="stack">
        <div>
            <label for="tipo_pessoa">Tipo de cadastro</label>
            <select name="tipo_pessoa" id="tipo_pessoa" required>
                <option value="pf" selected>Pessoa Física (Acesso de Usuário)</option>
                <option value="pj">Pessoa Jurídica (Cadastro de Empresa/Cliente)</option>
            </select>
        </div>

        <div id="cadastro-pf" class="cadastro-tipo stack">
            <div class="field-group two">
                <div>
                    <label for="nome">Nome completo</label>
                    <input type="text" name="nome" id="nome" autocomplete="name" required>
                </div>
                <div>
                    <label for="cpf">CPF</label>
                    <input type="text" name="cpf" id="cpf" placeholder="000.000.000-00" required>
                </div>
            </div>
            <div class="field-group two">
                <div>
                    <label for="email_pf">E-mail</label>
                    <input type="email" name="email" id="email_pf" placeholder="seuemail@empresa.com" required>
                </div>
                <div>
                    <label for="senha">Senha (mín. 6 caracteres)</label>
                    <input type="password" name="senha" id="senha" minlength="6" required>
                </div>
            </div>
        </div>

        <div id="cadastro-pj" class="cadastro-tipo stack" style="display:none;">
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
                    <input type="tel" name="telefone" id="telefone" placeholder="(11) 99999-9999">
                </div>
            </div>
            <div>
                <label for="endereco_pj">Endereço</label>
                <input type="text" name="endereco" id="endereco_pj" placeholder="Rua, número, cidade/UF">
            </div>
        </div>

        <div style="display:flex; gap:1rem; align-items:center; justify-content:space-between;">
            <button type="submit">Concluir cadastro</button>
            <a href="/login">Já tenho conta</a>
        </div>
    </form>
</section>

<script>
    const tipoPessoaSelect = document.getElementById('tipo_pessoa');
    const blocos = document.querySelectorAll('.cadastro-tipo');

    function atualizarBlocos() {
        blocos.forEach(bloco => {
            const ativo = bloco.id === `cadastro-${tipoPessoaSelect.value}`;
            bloco.style.display = ativo ? 'grid' : 'none';
            bloco.querySelectorAll('input, select').forEach(campo => {
                campo.disabled = !ativo;
            });
        });
    }

    tipoPessoaSelect?.addEventListener('change', atualizarBlocos);
    atualizarBlocos();
</script>
