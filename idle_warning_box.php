<!-- Idle Warning Popup -->
<div id="idle-warning-box" style="display:none;">
    <div class="idle-warning-content">
        <h3>⚠ Session Timeout Warning</h3>
        <p>You have been inactive for a while. Please interact with the page to stay logged in.</p>
        <button onclick="closeIdleWarning()">I'm Here</button>
    </div>
</div>

<style>
#idle-warning-box {
    position: fixed;
    top: 0; left: 0; right: 0; bottom: 0;
    background: rgba(0,0,0,0.5);
    display: none;
    align-items: center;
    justify-content: center;
    z-index: 9999;
}

.idle-warning-content {
    background: #fff;
    padding: 20px 30px;
    border-radius: 10px;
    box-shadow: 0px 5px 15px rgba(0,0,0,0.3);
    text-align: center;
    max-width: 350px;
}

.idle-warning-content h3 {
    margin-top: 0;
    color: #c0392b;
}
</style>

<script>
function closeIdleWarning() {
    document.getElementById('idle-warning-box').style.display = 'none';
}
</script>
