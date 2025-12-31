<script>
    function checkNotifications() {
        fetch('check_notifications.php')
            .then(response => response.json())
            .then(data => {
                document.getElementById('notification-count').textContent = data.unread_count;
                if (data.notifications) {
                    const notificationsDiv = document.getElementById('notifications');
                    notificationsDiv.innerHTML = data.notifications.map(n => `
                        <div class='alert alert-info' data-id='${n.notification_id}'>
                            ${n.message} (Order #${n.order_id} - ${n.created_at})
                            <button class='btn btn-sm btn-success float-end mark-read'>Mark Read</button>
                        </div>
                    `).join('');
                }
            });
    }

    setInterval(checkNotifications, 10000);
    checkNotifications();

    document.addEventListener('click', function(e) {
        if (e.target.classList.contains('mark-read')) {
            const notificationId = e.target.parentElement.getAttribute('data-id');
            fetch('mark_read.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: `notification_id=${notificationId}`
            }).then(() => checkNotifications());
        }
    });
</script>