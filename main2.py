from groq import Groq
import os

# safer: store your key in an environment variable
client = Groq(api_key="groq_key_here")

messages = []

print("Chat started. Type 'exit' to quit.\n")

while True:
    user_input = input("You: ")

    if user_input.lower() in ["exit", "quit"]:
        break

    messages.append({
        "role": "user",
        "content": user_input
    })

    completion = client.chat.completions.create(
        model="openai/gpt-oss-120b",
        messages=messages,
        temperature=1,
        max_completion_tokens=1000,
        top_p=1,
        stream=True
    )

    print("AI: ", end="", flush=True)

    full_response = ""

    for chunk in completion:
        content = chunk.choices[0].delta.content or ""
        print(content, end="", flush=True)
        full_response += content

    print("\n")

    messages.append({
        "role": "assistant",
        "content": full_response
    })