// New Thread Modal
const openNewThread  = document.getElementById('openNewThread');
const newThreadModal   = document.getElementById('newThreadModal');
const newThreadOverlay = document.getElementById('newThreadOverlay');
const closeNewThread = document.getElementById('closeNewThread');

function openModal() {
    newThreadModal.style.display = 'block';
    newThreadOverlay.style.display = 'block';
}
function closeModal() {
    newThreadModal.style.display = 'none';
    newThreadOverlay.style.display = 'none';
}

if (openNewThread) {
    openNewThread.addEventListener('click', openModal);
    closeNewThread.addEventListener('click', closeModal);
    newThreadOverlay.addEventListener('click', closeModal);
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') closeModal();
    });
}

// Category filter
document.getElementById('categoryFilter').addEventListener('click', function(e) {
    const btn = e.target.closest('.filter-btn');
    if (!btn) return;
    document.querySelectorAll('.filter-btn').forEach(b => b.classList.remove('active'));
    btn.classList.add('active');
    const cat = btn.dataset.cat;
    document.querySelectorAll('#postList .post-card').forEach(card => {
        card.style.display = (!cat || card.dataset.cat === cat) ? '' : 'none';
    });
});

// Create post
const newPostForm = document.getElementById('newPostForm');
if (newPostForm) {
    newPostForm.addEventListener('submit', function(e) {
        e.preventDefault();
        const fd = new FormData(newPostForm);
        fd.append('action', 'createpost');
        fetch('forum_process.php', { method: 'POST', body: fd })
            .then(r => r.json())
            .then(data => {
                const msg = document.getElementById('postResult');
                msg.className = 'form-message ' + (data.success ? 'success' : 'error');
                msg.textContent = data.success ? 'Thread posted! Refreshing...' : data.message;
                if (data.success) setTimeout(() => location.reload(), 1200);
            })
            .catch(() => {
                const msg = document.getElementById('postResult');
                msg.className = 'form-message error';
                msg.textContent = 'Error posting thread.';
            });
    });
}

// Delete post
document.querySelectorAll('.post-delete-btn').forEach(btn => {
    btn.addEventListener('click', function() {
        if (!confirm('Delete this thread and all its replies?')) return;
        const fd = new FormData();
        fd.append('action', 'deletepost');
        fd.append('public_id', this.dataset.publicid);
        fd.append('csrf_token', this.dataset.csrf);
        fetch('forum_process.php', { method: 'POST', body: fd })
            .then(r => r.json())
            .then(data => {
                if (data.success) this.closest('.post-card').remove();
                else alert(data.message);
            });
    });
});