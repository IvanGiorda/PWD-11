<html>
<head>
<title>WebSocket Chat</title>
<style type="text/css">
html,body {
    font: normal 0.9em arial, helvetica;
    background: #111;
    color: #eee;
}
#wrapper {
    width: 600px;
    margin: 20px auto;
}
#log {
    width: 100%;
    height: 400px;
    border: 1px solid #333;
    overflow: auto;
    padding: 10px;
    background: #222;
    border-radius: 5px;
    margin-bottom: 10px;
}
.msg {
    margin-bottom: 5px;
    padding: 5px;
    border-bottom: 1px solid #333;
}
.msg .user {
    font-weight: bold;
    color: #4CAF50;
}
.msg .text {
    color: #ddd;
}
.system {
    color: #888;
    font-style: italic;
    font-size: 0.8em;
}
input[type=text] {
    padding: 10px;
    border-radius: 3px;
    border: 1px solid #444;
    background: #333;
    color: white;
}
#msg { width: 400px; }
#alias { width: 100px; }
button {
    padding: 10px 15px;
    background: #4CAF50;
    color: white;
    border: none;
    cursor: pointer;
    border-radius: 3px;
}
button:hover { background: #45a049; }
button.quit { background: #f44336; }
</style>
<script type="text/javascript">
var socket;

function init() {
    var host = "ws://localhost:8000"; 
    try {
        socket = new WebSocket(host);
        log("System: Conectando al servidor...", "system");

        socket.onopen = function(msg) {
            log("System: Conectado. Bienvenido!", "system");
        };
        socket.onmessage = function(msg) {
            try {
                var data = JSON.parse(msg.data);
                if (data.type === 'chat') {
                    log("<strong>" + data.user + "</strong>: " + data.text);
                }
            } catch (e) {
                // Fallback for non-JSON?
                console.log(msg.data);
            }
        };
        socket.onclose = function(msg) {
            log("System: Desconectado.", "system");
        };
    }
    catch (ex) {
        log(ex, "system");
    }
    document.getElementById("msg").focus();
}

function send() {
    var txt = document.getElementById("msg");
    var message = txt.value.trim();
    var aliasInput = document.getElementById("alias");
    var alias = aliasInput.value.trim();

    if (!message) { return; }
    if (!alias) {
        alert("Debes ingresar un alias");
        return;
    }
    
    // Save alias
    localStorage.setItem('chat_alias', alias);

    var payload = {
        type: "chat",
        user: alias,
        text: message
    };

    txt.value = "";
    txt.focus();
    try {
        socket.send(JSON.stringify(payload));
    } catch (ex) {
        log(ex, "system");
    }
}

function quit() {
    if (socket != null) {
        log("System: Cerrando conexión...", "system");
        socket.close();
        socket = null;
    }
}

function reconnect() {
    quit();
    setTimeout(init, 500);
}

function log(msg, className) {
    className = className || "";
    var logDiv = document.getElementById("log");
    logDiv.innerHTML += "<div class='msg " + className + "'>" + msg + "</div>";
    logDiv.scrollTop = logDiv.scrollHeight; // Auto scroll
}

function onkey(event) { if (event.keyCode == 13) { send(); } }

window.onload = function() {
    init();
    var savedAlias = localStorage.getItem('chat_alias');
    if(savedAlias) document.getElementById("alias").value = savedAlias;
}
</script>
</head>
<body>
<div id="wrapper">
    <h3>🚀 WebSocket Chat</h3>
    <div id="log"></div>
    <div id="controls">
        <input id="alias" type="text" placeholder="Tu Nombre">
        <input id="msg" type="text" onkeypress="onkey(event)" placeholder="Escribe un mensaje..."/>
        <button onclick="send()">Enviar</button>
        <button class="quit" onclick="quit()">Salir</button>
        <button onclick="reconnect()">Reconectar</button>
    </div>
</div>
</body>
</html>
