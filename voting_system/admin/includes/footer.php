    </div><!-- end sidebar-content -->
</div><!-- end admin-layout -->

<footer style="background:#fff; border-top:1px solid var(--gray-200); padding:14px 24px; font-size:0.8rem; color:var(--gray-400); display:flex; justify-content:space-between; align-items:center;">
    <span>VoteMatrix VoteMatrix Admin &copy; <?= date('Y') ?></span>
    <span>Logged in as <strong><?= htmlspecialchars($_SESSION['admin_name']) ?></strong></span>
</footer>
</body>
</html>
