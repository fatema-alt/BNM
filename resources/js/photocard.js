import { toPng } from 'html-to-image';

window.downloadBnmPhotocard = async function (shortCode) {
    const node = document.getElementById('bnm-photocard-canvas');
    if (!node) return;

    const btn = document.getElementById('bnm-download-btn');
    if (btn) {
        btn.disabled = true;
        btn.innerText = 'Rendering PNG...';
    }

    try {
        const dataUrl = await toPng(node, {
            cacheBust: true,
            pixelRatio: 2,
        });

        const link = document.createElement('a');
        link.download = `bnm-photocard-${shortCode || 'news'}.png`;
        link.href = dataUrl;
        link.click();
    } catch (error) {
        console.error('Photocard export failed:', error);
        alert('Could not render PNG. Check browser console for details.');
    } finally {
        if (btn) {
            btn.disabled = false;
            btn.innerText = 'Download PNG for Facebook';
        }
    }
};
