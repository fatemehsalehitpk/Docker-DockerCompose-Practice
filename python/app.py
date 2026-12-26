import os
import json
import regex
from flask import Flask, request, jsonify
from openai import OpenAI

app = Flask(__name__)
key = os.getenv("OPENAI_API_KEY")
client = OpenAI(api_key=key, base_url="https://gapgpt.ir/platform-v2/tokens") if key else None

@app.route("/search", methods=["POST"])
def search():
    if not client:
        return jsonify({"error": "API Key تنظیم نشده است"}), 500
    data = request.get_json() or {}
    query = data.get("query", "")
    log_text = data.get("log_text", "")
    try:
        prompt = (
            f"Generate a valid Python regex pattern to find: {query}. "
            "Return ONLY a JSON object with keys 'regex' and 'description' (in Persian)."
        )
        resp = client.chat.completions.create(
            model="gpt-4o-mini",
            messages=[{"role": "user", "content": prompt}],
            response_format={"type": "json_object"}
        )
        result = json.loads(resp.choices[0].message.content)
        pattern = result.get("regex", "")
        matches = [m.group(0) for m in regex.finditer(pattern, log_text)]
        return jsonify({
            "regex": pattern,
            "description": result.get("description", ""),
            "matches": matches,
            "count": len(matches)
        })
    except Exception as e:
        return jsonify({"error": str(e)}), 502

if __name__ == "__main__":
    app.run(host="0.0.0.0", port=5000)