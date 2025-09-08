<!DOCTYPE html>
<html>

<head>
    <title>Laravel Public Chat</title>
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>

<body>
    <div class="container mt-5">
        <h2 class="text-center mb-4">🌐 Public Chat Room</h2>

        <div class="card">
            <div class="card-body" style="height: 400px; overflow-y: scroll;" id="chat-box">
                <ul id="messages" class="list-unstyled mb-0"></ul>
            </div>
            <div class="card-footer">
                <form id="chat-form" class="d-flex gap-2">
                    <input type="text" id="username" class="form-control" placeholder="Your name..." required>
                    <input type="text" id="message" class="form-control" placeholder="Type message..." required>
                    <button type="submit" class="btn btn-primary">Send</button>
                </form>
            </div>
        </div>
    </div>

    <!-- Scripts (CDN-based) -->
    <script src="https://cdn.jsdelivr.net/npm/axios/dist/axios.min.js"></script>
    <script src="https://js.pusher.com/7.2/pusher.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/laravel-echo/1.11.3/echo.iife.js"></script>

    <script>

        document.addEventListener('DOMContentLoaded', function (){
            let currentUser = null;
            const messagesDiv = document.getElementById('messages');
            const chatBox = document.getElementById('chat-box');


            function updateMessage(e) {
                console.log("update function run");
                console.log(e);
                let msgDiv = document.getElementById(`msg-${e.id}`);
                if (msgDiv) {
                    msgDiv.innerText = e.message;
                }

            }


            function removeMessage(id) {
                let msgDiv = document.getElementById(id);
                if (msgDiv) {
                    msgDiv.remove();

                }
            }

            function appendMessage(msg, time) {
                const messagesDiv = document.getElementById('messages');
                const div = document.createElement('div');
                div.id = msg.id; // assign unique ID
                div.classList.add('message');

                div.innerHTML =

                    `
                    <strong>${msg.username}:</strong>
                    <span id="msg-${msg.id}" class="message-text">${msg.message}</span>
                    <small>${time}</small>
                    <button class="btn btn-sm btn-success m-1" onclick="editMessage('${msg.id}')">✏️</button>
                    <button class="btn btn-sm btn-danger" onclick="deleteMessage('${msg.id}')">🗑️</button>
                    `;
                messagesDiv.appendChild(div);
                messagesDiv.scrollTop = messagesDiv.scrollHeight;

            }

            window.editMessage = function (id){
                console.log("edit");
                let newMessage = prompt("Edit your message:");
                if (!newMessage) return;

                axios.post(`${window.location.origin}/chat/edit`, {
                    id: id,
                    message: newMessage
                }).then(
                    res =>{
                        updateMessage(res.data);
                        console.log("Message edited:");

                    }).catch(err => console.error(err));
            };



            window.deleteMessage = function(id) {
                if(!confirm('Are you sure you want to delete this message?')) return;
                axios.post(`${window.location.origin}/chat/delete`, {
                    id: id
                }).then(
                    res =>{
                        removeMessage(id);
                        console.log("Message deleted:", res.data);

                    }
                ).catch(err => console.error(err));

                };


            axios.defaults.headers.common['X-CSRF-TOKEN'] = document.querySelector('meta[name="csrf-token"]').content;
            fetch(`${window.location.origin}/chat/history`)
                .then(res => res.json())
                .then(data => {
                    data.forEach(msg => {
                        appendMessage(msg, new Date().toLocaleTimeString([], {
                            timeStyle: "short"

                        }));
                    });
                });



            const echo = new Echo({
                broadcaster: 'pusher',
                key: 'local',
                wsHost: window.location.hostname,
                wsPort: 6001,
                forceTLS: false,
                disableStats: true,
                enabledTransports: ['ws', 'wss'],
            });


            echo.channel('public-chat')

                .listen('.chat.message', (e) => {
                    console.log(e);
                    console.log("public channel");
                    console.log("send messeges");

                    appendMessage(e, new Date().toLocaleTimeString([], {
                        timeStyle: "short"
                    }));
                })
                .listen('.chat.edited', (e) => {   // edit other browsers
                    console.log(e);
                    console.log("edit channel other browser");

                    console.log("other browser");

                    // updateMessage(e);

                    let msgDiv = document.getElementById("msg-"+ e.id);
                    if (msgDiv) {
                        msgDiv.innerText = e.newMessage;
                        // msgDiv.querySelector("strong").nextSibling.textContent = " " + e.message.text;
                    }
                })
                .listen('.chat.deleted', (e) => {
                    console.log(e);
                    console.log("delete channel");

                    removeMessage(e.id)

                    // let msgDiv = document.getElementById(e.id);
                    // if (msgDiv) {
                    //     msgDiv.remove();
                    // }
                });
            //{


            document.getElementById('chat-form').addEventListener('submit', function(e) {
                e.preventDefault();
                const usernameInput = document.getElementById('username');
                const messageInput = document.getElementById('message');
                const username = usernameInput.value.trim();
                const message = messageInput.value.trim();
                if (!username || !message) return;
                if (!currentUser) {
                    currentUser = username;
                    usernameInput.disabled = true;
                }

                var data1 = {
                    username,
                    message
                };

                appendMessage(data1, new Date().toLocaleTimeString([], {
                    timeStyle: "short"
                }));

                axios.post(`${window.location.origin}/chat/send`, {
                    username,
                    message
                }).catch(err => console.error('Send failed', err));

                messageInput.value = '';
            });
            

        });


        //
        // axios.defaults.headers.common['X-Requested-With'] = 'XMLHttpRequest';
        //
        // let token = document.head.querySelector('meta[name="csrf-token"]');
        //
        // if (token) {
        //     console.log('token');
        //     console.log(token.content);
        //     axios.defaults.headers.common['X-CSRF-TOKEN'] = token.content;
        // } else {
        //     // console.error('CSRF token not found!');
        //     console.log('CSRF token not found!');
        // }
        //
        //
        //
        // function appendMessage(username, message, time ) {
        //     const html = `<li><strong>${username}:</strong> ${message}</li>`;
        //     const messagesList = document.getElementById('messages');
        //     messagesList.innerHTML += html;
        //
        //     const chatBox = document.getElementById('chat-box');
        //     chatBox.scrollTop = chatBox.scrollHeight;
        // }
        //
        //
        //
        //
        // document.addEventListener('DOMContentLoaded', function () {
        //     const messagesDiv = document.getElementById('messages');
        //     fetch('http://localhost:8000/chat/history')
        //         .then(res => res.json())
        //         .then(data =>{
        //             data.forEach(msg => {
        //                 appendMessage(msg.username, msg.message, new Date().toLocaleTimeString([], { timeStyle: "short" }) );
        //
        //             });
        //         });
        //
        // });
        //
        //
        //
        // let currentUser = null; // declare outside
        //
        // // CSRF
        // axios.defaults.headers.common['X-CSRF-TOKEN'] = document.querySelector('meta[name="csrf-token"]').content;
        //
        // const echo = new Echo({
        //     broadcaster: 'pusher',
        //     key: 'local',
        //     wsHost: window.location.hostname,
        //     wsPort: 6001,
        //     forceTLS: false,
        //     disableStats: true,
        //     enabledTransports: ['ws', 'wss'],
        // });
        //
        // // Receive messages from others
        // echo.channel('public-chat')
        //     .listen('.chat.message', function(e) {
        //         console.log(e);
        //         console.log('public-channel');
        //         // Don't append if it's my own message
        //         // if (e.username !== currentUser) {
        //         //     appendMessage(e.username, e.message, new Date().toLocaleTimeString([], { timeStyle: "short" }) );
        //             appendMessage(e, new Date().toLocaleTimeString([], {
        //                 timeStyle: "short" }) );
        //         // }
        //     })
        //     .listen('.chat.edited', (e) => {
        //         console.log(e);
        //         console.log('edit channel');
        //         const div = document.getElementById(e.id);
        //         if(div) div.querySelector('.message-text').textContent = e.newMessage;
        //     })
        //     .listen('.chat.deleted', (e) => {
        //         console.log(e);
        //         console.log('delete channel');
        //         const div = document.getElementById(e.id);
        //         if(div) div.remove();
        //     });
        //
        //
        //
        //
        // // Send message
        // document.getElementById('chat-form').addEventListener('submit', function(e) {
        //     e.preventDefault();
        //
        //     const usernameInput = document.getElementById('username');
        //     const messageInput = document.getElementById('message');
        //
        //     const username = usernameInput.value.trim();
        //     const message = messageInput.value.trim();
        //
        //     if (!username || !message) return;
        //
        //     // Set the current user ONCE when sending
        //     if (!currentUser) {
        //         currentUser = username;
        //         usernameInput.disabled = true; // <== lock username
        //     }
        //
        //     appendMessage(username, message, new Date().toLocaleTimeString([], { timeStyle: "short" }) ); // Immediate UI update
        //
        //
        //     // axios.post(`${window.location.origin}/Workshop/SocialNetworkSystem/ChatApplication/public/chat/send`
        //     // axios.post(`${window.location.origin}/chat/send`, {
        //     // axios.post('http://127.0.0.1:8000/chat/send', {
        //     //     username,
        //     //     message
        //     // }).catch(err => console.error('Send failed', err));
        //
        //     fetch('http://127.0.0.1:8000/chat/send', {
        //         method: 'POST',
        //         headers: {
        //             'Content-Type': 'application/json',
        //             'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
        //         },
        //         body: JSON.stringify({ username, message })
        //     })
        //         .then(res => {
        //             if (!res.ok) {
        //                 return res.text().then(text => { throw new Error(text) });
        //             }
        //             return res.json();
        //         })
        //         .then(data => console.log(data))
        //         .catch(error => console.error(error));
        //
        //     // axios.post('http://127.0.0.1:8000/some-route', data, { withCredentials: true })
        //     messageInput.value = '';
        // });
        //
        // // axios.get("get/messeges", {
        // //      appendMessage(username, message);
        // // }.catch()
        // // {
        //
        // // });
    </script>


</body>

</html>
