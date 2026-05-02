from flask import Flask, request, jsonify
from groq import Groq

app = Flask(__name__)

client = Groq(api_key="groq_key_here")

# memory per chat
chats = {}

@app.route("/chat", methods=["POST"])
def chat():
    data = request.json

    chat_id = str(data.get("chat_id"))
    message = data.get("message")

    if not chat_id or not message:
        return jsonify({"error": "missing chat_id or message"}), 400

    if chat_id not in chats:
        chats[chat_id] = []

    # add user message
    chats[chat_id].append({
        "role": "user",
        "content": message
    })

    # call Groq
    response = client.chat.completions.create(
        model="openai/gpt-oss-120b",
        messages=chats[chat_id],
        temperature=1,
        max_completion_tokens=512
    )

    reply = response.choices[0].message.content

    # add assistant reply
    chats[chat_id].append({
        "role": "assistant",
        "content": reply
    })

    return jsonify({
        "reply": reply
    })


if __name__ == "__main__":
    app.run(host="0.0.0.0", port=5005, debug=True)