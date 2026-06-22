// After login/register on this page, reload back here instead of going to index.php
window.postLoginRedirect = window.location.href;

// Read post ID from URL — never from the DOM
const postId = new URLSearchParams(window.location.search).get('id');

// Submit reply
const replyForm = document.getElementById('replyForm');
if (replyForm) {
    replyForm.addEventListener('submit', function(e) {
        e.preventDefault();
        const fd = new FormData(replyForm);
        fd.append('action', 'createreply');
        fd.append('public_id', postId);
        fetch('forum_process.php', { method: 'POST', body: fd })
            .then(r => r.json())
            .then(data => {
                const msg = document.getElementById('replyResult');
                msg.className = 'form-message ' + (data.success ? 'success' : 'error');
                msg.textContent = data.success ? 'Reply posted!' : data.message;
                if (data.success && data.reply) {
                    const initial = escHtml(data.reply.author.charAt(0).toUpperCase());
                    const html = `
                    <div class="reply-card" id="reply-${data.reply.reply_id}">
                        <div class="reply-avatar">${initial}</div>
                        <div class="reply-content">
                            <div class="reply-meta">
                                <span class="reply-author">${escHtml(data.reply.author)}</span>
                                <span class="reply-date">Just now</span>
                            </div>
                            <div class="reply-body">${escHtml(data.reply.body)}</div>
                        </div>
                    </div>`;
                    const list = document.getElementById('replyList');
                    const empty = list.querySelector('.empty-replies');
                    if (empty) empty.remove();
                    list.insertAdjacentHTML('beforeend', html); // nosemgrep: typescript.react.security.audit.react-unsanitized-method.react-unsanitized-method
                    const total = list.querySelectorAll('.reply-card').length;
                    document.getElementById('replyCount').textContent = total + (total === 1 ? ' Reply' : ' Replies');
                    replyForm.reset();
                }
            })
            .catch(() => {
                const msg = document.getElementById('replyResult');
                msg.className = 'form-message error';
                msg.textContent = 'Error posting reply.';
            });
    });
}

// Delete thread
const delBtn = document.querySelector('.op-delete-btn');
if (delBtn) {
    delBtn.addEventListener('click', function() {
        if (!confirm('Delete this thread and all its replies?')) return;
        const fd = new FormData();
        fd.append('action', 'deletepost');
        fd.append('public_id', postId);
        fd.append('csrf_token', this.dataset.csrf);
        fetch('forum_process.php', { method: 'POST', body: fd })
            .then(r => r.json())
            .then(data => {
                if (data.success) window.location.href = 'forum.php';
                else alert(data.message);
            });
    });
}

function escHtml(s) {
    return s.replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
}