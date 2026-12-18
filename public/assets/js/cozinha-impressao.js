// Somente itens novos observados nesta tela. A primeira carga é a referência.
window.iniciarImpressaoCozinha = function (fila) {
    const btn = document.getElementById('kds-impressao');
    const vistos = new Set(fila.flatMap(p => p.itens.map(i => i.id)));
    let ativo = false;
    btn.onclick = () => {
        ativo = !ativo;
        btn.setAttribute('aria-pressed', String(ativo));
        btn.classList.toggle('active', ativo);
        btn.textContent = ativo ? 'Impressão automática ligada' : 'Impressão automática desligada';
    };
    const frame = document.createElement('iframe');
    frame.title = 'Comandas da cozinha';
    frame.style.cssText = 'position:fixed;width:1px;height:1px;left:-9999px;border:0';
    document.body.append(frame);
    const doc = frame.contentDocument;
    const estilo = doc.createElement('style');
    estilo.textContent = '@page{margin:3mm}body{margin:0;font:15px monospace;width:70mm}article+article{break-before:page}pre{white-space:pre-wrap;overflow-wrap:anywhere}';
    doc.head.append(estilo);
    return pedidos => {
        doc.body.replaceChildren();
        for (const pedido of pedidos) {
            const novos = pedido.itens.filter(i => !vistos.has(i.id));
            novos.forEach(i => vistos.add(i.id));
            if (!ativo || !novos.length || !['pendente','em_preparo'].includes(pedido.kds_status)) continue;
            const folha = doc.createElement('article');
            const titulo = doc.createElement('h3');
            titulo.textContent = pedido.numero_pedido + ' · ' + (pedido.mesa_comanda || pedido.tipo);
            const texto = doc.createElement('pre');
            texto.textContent = [new Date().toLocaleString('pt-BR'), pedido.observacao,
                ...novos.map(i => i.quantidade + ' × ' + i.descricao + (i.observacao ? '\n  ' + i.observacao : ''))
            ].filter(Boolean).join('\n\n');
            folha.append(titulo, texto);
            doc.body.append(folha);
        }
        if (doc.body.childElementCount) frame.contentWindow.print();
    };
};
