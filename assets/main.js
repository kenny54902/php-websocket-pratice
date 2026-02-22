class WebSocketConnection {
    constructor(el) {
        this.el = el;
        this.el.querySelector('.send-button').addEventListener('click', () => {
            this.send.bind(this)();
        });
        this.el.__heartbeat = setInterval(() => {
            this.heartbeat();
        }, 10 * 1000);
    }

    connect() {
        this.ws = new WebSocket('wss://ws-test.aurahehexd.cc/ws/');
        this.appendLog(`${this.el.id} ws connected`);

        this.ws.onmessage = (e) => {
            const data = JSON.parse(e.data);
            if (data.status && data.action == 'default') {
                this.appendChatroom(data.data.message);
            }
            if (data.status && data.action == 'pong') {
                this.appendLog(`${this.el.id} pong`);
            }
            if (!data.status) {
                this.appendLog(`${this.el.id} ${data.message}`);
            }
        };

        this.ws.onclose = () => {
            this.appendLog(`${this.el.id} ws closed`);
            clearInterval(this.el.__heartbeat);
        };
    }

    send() {
        const name = this.el.querySelector('input[name="name"]');
        const message = this.el.querySelector('input[name="message"]');
        this.ws.send(JSON.stringify({ action: 'send_message', data: { 'name': name.value, 'message': message.value } }));
        this.appendLog(`${name.value} send message : ${message.value}`);
    }

    heartbeat() {
        this.ws.send(JSON.stringify({ action: 'ping' }));
        this.appendLog(`${this.el.id} ping`);
    }

    appendLog(message) {
        const textarea = this.el.closest('.flex')?.querySelector('.log-container textarea');
        if (textarea) textarea.value += `${message}\n`;
        textarea.scrollTop = textarea.scrollHeight;
    }

    appendChatroom(message) {
        const textarea = this.el.closest('.flex')?.querySelector('.chatroom-container textarea');
        if (textarea) textarea.value += `${message}\n`;
    }
}



document.addEventListener('DOMContentLoaded', () => {
    const wsConnections = document.querySelectorAll('.ws-connection');
    wsConnections.forEach(wsConnection => {
        const ws = new WebSocketConnection(wsConnection);
        ws.connect();
    });
});

