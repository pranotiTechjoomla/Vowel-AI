<?php

?>

<!DOCTYPE html>
<html>
<head>
    <title>Vowel Chatbot</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background: #fff;
        }
        .chat-container {
            
            /* margin: 50px auto; */
            background: #fff;
            padding: 15px;
            border-radius: 6px;
            box-shadow: 0 0 10px rgba(0,0,0,0.1);
        }
        .messages {
           height: calc(100vh - 203px); 
            overflow-y: auto;
            padding: 16px;
            background: #e8f0fe;
            border-radius: 0 0 14px 14px;
            border: 1px solid #e5e7eb;
            display: flex;
            flex-direction: column;
            gap: 12px;
        }
   
        /* User message */
            .messages .user {
            align-self: flex-start;
             background: linear-gradient(135deg, #09327f, #60a5fa);
              color: #fff;
             border-radius: 4px 13px 13px 13px;
            padding: 7px 10px;
            font-size: 14px;
            position: relative;
            }
            .messages .user::before {
                content: "";
                position: absolute;
                left: -2px;
                top: -3px;
                width: 0;
                height: 0;
                border-top: 6px solid transparent;
                border-bottom: 6px solid transparent;
                border-right: 6px solid #09327f;
                transform: rotate(130deg);
            }

       /* Bot message */
            .messages .bot {
                position:relative;
            align-self: flex-end;
            background: #ffffff;
            color: #1f2937;
            border-radius: 13px 4px 13px 13px;
              padding: 7px 10px;
            font-size: 14px;
            }
            .messages .bot::before {
                content: "";
                position: absolute;
                right: -3px;
                top: -3px;

                width: 0;
                height: 0;

                border-top: 6px solid transparent;
                border-bottom: 6px solid transparent;
                border-left: 6px solid #fff;

                transform: rotate(-130deg);
                }
            .chat-footer {
                padding: 14px 0px;
                display: flex;
                gap: 10px;
                border-top: 1px solid #e5e7eb;
                background: #ffffff;
            }
            /* Optional label styling */
            .messages span {
            display: block;
            font-size: 11px;
            font-weight: 600;
            opacity: 0.7;
            margin-bottom: 4px;
            }
      
        .chat-footer input {
            flex: 1;
            padding: 12px 14px;
            border-radius: 14px;
            border: 1px solid #d1d5db;
            font-size: 14px;
            outline: none;
            }
        /* button {
            padding: 6px 10px;
            margin-left: 5px;
            cursor: pointer;
        } */
     
     .chat-footer button {
        padding: 12px 16px;
        border-radius: 14px;
        border: none;
        font-size: 14px;
        font-weight: 500;
        cursor: pointer;
    }

        /* Send */
        .chat-footer .send {
        background: linear-gradient(135deg, #3b82f6, #2563eb);
        color: #fff;
        }

        /* Reset */
        .chat-footer .reset {
        background: #f3f4f6;
        color: #374151;
        }
        .chat-header {
    height: 52px;
    padding: 0 16px;
    border-radius: 14px 14px 0 0;
    background: linear-gradient(135deg, #09327f, #3b82f6);
    color: #fff;

    display: flex;
    align-items: center;
    justify-content: space-between;
}

.chat-close {
    background: rgba(255, 255, 255, 0.2);
    border: none;
    color: #fff;
    font-size: 18px;
    width: 32px;
    height: 32px;
    border-radius: 50%;
    cursor: pointer;
}

.chat-close:hover {
    background: rgba(255, 255, 255, 0.35);
}




    </style>
</head>

<body>

<div class="chat-container">
  
 <div class="chat-header">
        <span>Chat with us</span>
        <button class="chat-close" onclick="closeChat()">✕</button>
    </div>
    <div class="messages" id="messages"></div>
    <div class="chat-footer">
    <input type="text" id="question" placeholder="Ask something..." />
    
    <button class="send" onclick="askQuestion()">  <span class="icon">➤</span></button>
    <button class="reset" onclick="resetThread()">Reset</button>
    </div>
</div>

<script>
    let threadId = "";

    function addMessage(text, className) {
        const div = document.createElement("div");
        div.className = className;
        div.innerText = text;
        document.getElementById("messages").appendChild(div);
        document.getElementById("messages").scrollTop =
            document.getElementById("messages").scrollHeight;
    }

    async function askQuestion() {
        const question = document.getElementById("question").value.trim();
        if (!question) return;

        addMessage("" + question, "user");
        document.getElementById("question").value = "";

        const payload = {
            question: question,
            threadId: threadId,
            language: "",
            sampleSize: 500
        };

        try {
            const response = await fetch(
                "/administrator/chatBiApi.php",
                {
                    method: "POST",
                    headers: {
                        "Accept": "application/json",
                        "Content-Type": "application/json"
                    },
                    body: JSON.stringify(payload)
                }
            );

            const data = await response.json();

            // Show summary as bot response
            if (data.summary) {
                addMessage("🤖 " + data.summary, "bot");
            }

            // Save threadId for next question
            if (data.threadId) {
                threadId = data.threadId;
            }

        } catch (error) {
            addMessage("🤖 Error connecting to server.", "bot");
            console.error(error);
        }
    }

    function resetThread() {
        threadId = "";
        addMessage("Bot: Conversation reset.", "bot");
    }
</script>
<script>
function closeChat() {
    // call parent page function
    window.parent.closeChatbot();
}
</script>
</body>
</html>
