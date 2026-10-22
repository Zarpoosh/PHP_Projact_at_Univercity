const card = document.getElementById('card');
const usernameEl = document.getElementById('username');
const logoutBtn = document.getElementById('logoutBtn');

async function checkAuth() {
    try {
        const res = await fetch('api/me.php');
        if (!res.ok) throw new Error('unauthorized');

        const data = await res.json();
        usernameEl.textContent = data.user; // textContent: امن در برابر XSS
        card.hidden = false;
    } catch {
        window.location.href = 'index.html';
    }
}

logoutBtn.addEventListener('click', async () => {
    logoutBtn.disabled = true;
    try {
        const res = await fetch('api/logout.php', { method: 'POST' });
        const data = await res.json();
        window.location.href = data.redirect;
    } catch {
        logoutBtn.disabled = false;
    }
});

checkAuth();