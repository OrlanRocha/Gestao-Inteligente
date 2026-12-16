<main class="main-login" style="padding: 2rem 1rem;">
    <div class="login-box" style="max-width: 720px;">
        <div class="shadow bg-branco p-8" style="border-radius: 8px;">
            <div class="txt-center" style="margin-bottom: 1.5rem;">
                <a href="/" title="Voltar para a página inicial">
                    <img src="/assets/images/indice.png" alt="Gestão Inteligente" style="max-width: 110px;">
                </a>
                <h2 class="color-f-3" style="margin: 0.75rem 0 0.25rem;">Criar conta no GEIN</h2>
                <p class="gein-muted">Selecione o tipo de cadastro e preencha os dados abaixo.</p>
            </div>

            <form method="post" action="/cadastro" id="register-form" class="gein-form">
                <div>
                    <label for="tipo_pessoa">Tipo de cadastro</label>
                    <select name="tipo_pessoa" id="tipo_pessoa" required>
                        <option value="pf" selected>Pessoa Física (Acesso após aprovação)</option>
                        <option value="pj">Pessoa Jurídica (Cadastro de Empresa/Cliente)</option>
                    </select>
                </div>

                <div id="cadastro-pf" class="cadastro-tipo gein-form">
                    <div class="gein-fields two">
                        <div>
                            <label for="nome">Nome completo</label>
                            <input type="text" name="nome" id="nome" autocomplete="name" required>
                        </div>
                        <div>
                            <label for="cpf">CPF</label>
                            <input type="text" name="cpf" id="cpf" placeholder="000.000.000-00" required>
                        </div>
                    </div>
                    <div class="gein-fields two">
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

                <div id="cadastro-pj" class="cadastro-tipo gein-form" style="display:none;">
                    <div class="gein-fields two">
                        <div>
                            <label for="razao_social">Razão social</label>
                            <input type="text" name="razao_social" id="razao_social">
                        </div>
                        <div>
                            <label for="cnpj">CNPJ</label>
                            <input type="text" name="cnpj" id="cnpj" placeholder="00.000.000/0000-00">
                        </div>
                    </div>
                    <div class="gein-fields two">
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

                <div style="display:flex; justify-content:space-between; align-items:center; margin-top: 0.5rem;">
                    <button type="submit" class="btn btn-login" style="width:auto; padding: 0.65rem 1.5rem;">Concluir cadastro</button>
                    <a href="/login">Já tenho conta &rarr;</a>
                </div>
            </form>
        </div>
    </div>
</main>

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
