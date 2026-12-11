<section class="card" style="background: linear-gradient(135deg, #0c63e4 0%, #1e3a8a 100%); color: #fff; border: none; padding: 2.25rem;">
    <h2 style="font-size: 1.9rem; margin-bottom: 0.6rem;">Gestão Inteligente para PDV, Delivery e Operações</h2>
    <p style="max-width: 700px; color: #dbeafe; font-size: 1.05rem; margin-bottom: 1.5rem;">
        Controle vendas no balcão e delivery, estoque em tempo real com movimentações automáticas, ponto eletrônico da equipe, carteira de clientes e assinaturas em uma única plataforma.
    </p>
    <div class="actions">
        <?php if (!empty($authUser)): ?>
            <a class="button" style="background:#fff; color:#0c63e4;" href="/dashboard">Ir para o Dashboard</a>
            <a class="button" style="background:rgba(255,255,255,0.16); color:#fff;" href="/pdv">Abrir PDV</a>
        <?php else: ?>
            <a class="button" style="background:#fff; color:#0c63e4;" href="/login">Entrar no sistema</a>
            <a class="button" style="background:rgba(255,255,255,0.16); color:#fff;" href="/cadastro">Criar conta gratuita</a>
            <a class="button" style="background:rgba(255,255,255,0.16); color:#fff;" href="/planos">Ver planos</a>
        <?php endif; ?>
    </div>
</section>

<section class="grid metrics">
    <div class="metric">
        <h3>Produtos ativos</h3>
        <strong><?= number_format((float) ($metrics['produtos'] ?? 0), 0, ',', '.'); ?></strong>
        <span class="badge info">Controle de estoque</span>
    </div>
    <div class="metric">
        <h3>Clientes</h3>
        <strong><?= number_format((float) ($metrics['clientes'] ?? 0), 0, ',', '.'); ?></strong>
        <span class="badge info">Carteira cadastrada</span>
    </div>
    <div class="metric">
        <h3>Assinaturas ativas</h3>
        <strong><?= number_format((float) ($metrics['assinaturasAtivas'] ?? 0), 0, ',', '.'); ?></strong>
        <span class="badge success">Recorrência ativa</span>
    </div>
    <div class="metric">
        <h3>Faturamento hoje</h3>
        <strong>R$ <?= number_format((float) ($metrics['faturamentoDia'] ?? 0), 2, ',', '.'); ?></strong>
        <span class="badge success">PDV e Delivery</span>
    </div>
</section>

<section class="grid three">
    <div class="card">
        <h3>PDV &amp; Delivery</h3>
        <p class="muted">Registre pedidos de balcão e entrega com baixa automática de estoque e controle de status em tempo real.</p>
    </div>
    <div class="card">
        <h3>Estoque &amp; Movimentações</h3>
        <p class="muted">Acompanhe entradas, saídas, ajustes, alertas de estoque mínimo e histórico completo de cada item.</p>
    </div>
    <div class="card">
        <h3>Ponto &amp; Equipe</h3>
        <p class="muted">Abra e encerre turnos dos colaboradores com cálculo automático de horas trabalhadas.</p>
    </div>
</section>
