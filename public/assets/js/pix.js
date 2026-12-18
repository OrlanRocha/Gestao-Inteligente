document.querySelectorAll('.pix-dinamico').forEach(form => {
    const btn = form.querySelector('button');
    const msg = form.querySelector('output');
    const qr = form.querySelector('img');
    const codigo = form.querySelector('textarea');
    async function consultar() {
        try {
            const resp = await fetch(form.action, {
                method: 'POST', body: new FormData(form), headers: {Accept:'application/json'}
            });
            const data = await resp.json();
            if (!resp.ok || !data.estado) throw new Error(data.message || 'Confira a cobrança no provedor.');
            if (data.estado !== 'pendente') {
                qr.hidden = codigo.hidden = true;
                msg.textContent = data.estado === 'pago' ? 'Pix confirmado no caixa.' : 'Cobrança encerrada sem pagamento.';
                setTimeout(() => location.reload(), 1800);
                return;
            }
            msg.textContent = 'Aguardando confirmação do Mercado Pago…';
            if (data.imagem && qr.hidden) {
                qr.src = 'data:image/png;base64,' + data.imagem;
                qr.hidden = false;
            }
            if (data.codigo && codigo.hidden) {
                codigo.value = data.codigo;
                codigo.hidden = false;
                codigo.onclick = () => codigo.select();
            }
            if (!form.elements.consulta) {
                const campo = document.createElement('input');
                campo.type = 'hidden';
                campo.name = 'consulta';
                campo.value = '1';
                form.append(campo);
            }
            setTimeout(consultar, 8000);
        } catch (e) {
            msg.textContent = 'Confirmação interrompida. ' + e.message;
            btn.textContent = 'Retomar Pix';
            btn.disabled = false;
        }
    }
    form.addEventListener('submit', e => {
        e.preventDefault();
        if (btn.disabled) return;
        btn.disabled = true;
        const manual = form.closest('details').querySelector('.pos-receber');
        if (manual) manual.hidden = true;
        msg.textContent = 'Consultando Pix…';
        consultar();
    });
});
