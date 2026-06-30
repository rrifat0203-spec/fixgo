    </div> <!-- End container -->

    <footer style="margin-top: auto; padding: 2rem; border-top: 1px solid var(--border-color); background: rgba(15, 23, 42, 0.4); text-align: center;">
        <p style="color: var(--text-muted); font-size: 0.85rem;">
            &copy; <?= date('Y') ?> Fix & Go. All rights reserved. &bull; Made with <i class="ri-heart-fill" style="color: var(--accent-danger);"></i> for Assessment 3.
        </p>
    </footer>

    <!-- Universal Alert/Toast Script if needed -->
    <script>
        // Universal modal helpers
        function openModal(id) {
            document.getElementById(id).style.display = 'flex';
        }

        function closeModal(id) {
            document.getElementById(id).style.display = 'none';
        }

        // Close modal when clicking outside contents
        window.onclick = function(event) {
            if (event.target.classList.contains('modal')) {
                event.target.style.display = 'none';
            }
        }
    </script>
</body>
</html>
