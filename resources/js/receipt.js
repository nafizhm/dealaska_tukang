export function initializeReceipt() {
    const modal = document.getElementById('receipt-modal');
    if (!modal) return;

    const frame = document.getElementById('receipt-frame');
    const status = document.getElementById('receipt-status');
    const printButton = document.getElementById('receipt-print');
    const shareButton = document.getElementById('receipt-share');
    const pdfLink = document.getElementById('receipt-pdf');
    const whatsappLink = document.getElementById('receipt-whatsapp');
    let shareUrl = '';
    let requestController = null;
    let currentPreviewUrl = '';

    frame.addEventListener('load', () => {
        if (!modal.open || frame.contentWindow.location.href !== currentPreviewUrl) return;
        const loaded = Boolean(frame.contentDocument?.querySelector('.receipt-sheet'));
        printButton.disabled = !loaded;
        shareButton.disabled = !loaded;
        status.textContent = loaded ? 'Kwitansi siap dicetak atau diunduh.' : 'Kwitansi gagal dimuat. Tutup modal dan coba lagi.';
    });

    document.querySelectorAll('[data-receipt-preview]').forEach(button => {
        button.addEventListener('click', () => {
            requestController?.abort();
            whatsappLink.hidden = true;
            shareButton.textContent = 'Kirim';
            printButton.disabled = true;
            shareButton.disabled = true;
            currentPreviewUrl = button.dataset.receiptPreview;
            document.getElementById('receipt-print-form').action = button.dataset.receiptPrint;
            pdfLink.href = button.dataset.receiptPdf;
            const filename = `kwitansi-${button.dataset.receiptId}.pdf`;
            shareUrl = button.dataset.receiptShare;
            pdfLink.download = filename;
            document.getElementById('receipt-modal-title').textContent = `Kwitansi #${button.dataset.receiptId}`;
            status.textContent = 'Memuat kwitansi…';
            frame.src = currentPreviewUrl;
            modal.showModal();

        });
    });

    shareButton.addEventListener('click', async () => {
        const rawPhone = (modal.dataset.phone ?? '').trim();
        let phone = rawPhone.replace(/\D/g, '');
        if (phone.startsWith('0')) phone = '62' + phone.slice(1);
        else if (phone.startsWith('8')) phone = '62' + phone;
        if (!/^[+\d() .-]+$/.test(rawPhone) || !/^[1-9]\d{7,14}$/.test(phone)) {
            status.textContent = 'Nomor telepon tukang belum diisi atau tidak valid. Perbarui nomor di Data Tukang, lalu muat ulang halaman ini.';
            whatsappLink.hidden = true;
            window.alert(status.textContent);
            return;
        }
        const popup = window.open('about:blank', '_blank');
        if (popup) popup.opener = null;
        const controller = new AbortController();
        requestController = controller;
        shareButton.disabled = true;
        shareButton.textContent = 'Menyiapkan…';
        status.textContent = 'Membuat PDF kwitansi dan rekap pembayaran…';
        whatsappLink.hidden = true;
        try {
            const response = await fetch(shareUrl, {
                method: 'POST',
                signal: controller.signal,
                headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content },
                body: JSON.stringify({ week: modal.dataset.week }),
            });
            const result = await response.json();
            if (result.errors?.phone) window.alert(result.errors.phone[0]);
            if (!response.ok) throw new Error(Object.values(result.errors ?? {}).flat()[0] || result.message || 'Gagal membuat lampiran. Coba lagi.');
            if (controller.signal.aborted) return;
            whatsappLink.href = result.whatsapp_url;
            if (popup && !popup.closed) popup.location.replace(result.whatsapp_url);
            else whatsappLink.hidden = false;
            status.textContent = popup && !popup.closed
                ? 'Dua PDF siap. Pesan WhatsApp berisi tautan kwitansi dan rekap pembayaran. Tekan kirim di WhatsApp.'
                : 'Dua PDF siap. Klik Buka WhatsApp untuk mengirim pesan beserta tautan lampiran.';
        } catch (error) {
            if (popup && !popup.closed) popup.close();
            if (error.name !== 'AbortError') status.textContent = error.message;
        } finally {
            if (requestController === controller) {
                shareButton.disabled = false;
                shareButton.textContent = 'Kirim';
            }
        }
    });

    modal.addEventListener('close', () => {
        requestController?.abort();
        frame.removeAttribute('src');
    });
}
