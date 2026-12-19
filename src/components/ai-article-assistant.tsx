"use client";

import { useEffect, useRef, useState } from "react";
import { assistArticle } from "@/app/actions/newsroom";

type AssistantMode = "write" | "edit" | "polish";
type ChatMessage = {
  role: "user" | "assistant";
  text: string;
};

export function AiArticleAssistant() {
  const [mode, setMode] = useState<AssistantMode>("write");
  const [message, setMessage] = useState("");
  const [messages, setMessages] = useState<ChatMessage[]>([]);
  const [status, setStatus] = useState("");
  const [isWorking, setIsWorking] = useState(false);
  const messagesEndRef = useRef<HTMLDivElement>(null);

  useEffect(() => {
    messagesEndRef.current?.scrollIntoView({ behavior: "smooth" });
  }, [messages, isWorking]);

  async function sendMessage() {
    const text = message.trim();
    if (!text || isWorking) return;

    const bodyField = document.getElementById("story-body") as HTMLTextAreaElement | null;
    const lastAssistantReply = [...messages]
      .reverse()
      .find((entry) => entry.role === "assistant")?.text ?? "";
    const sourceText = bodyField?.value.trim() || lastAssistantReply;
    const nextMessages: ChatMessage[] = [...messages, { role: "user", text }];

    setMessages(nextMessages);
    setMessage("");
    setStatus("");
    setIsWorking(true);
    try {
      const formData = new FormData();
      formData.set("mode", mode);
      formData.set("instruction", text);
      formData.set("source_text", sourceText);
      formData.set("conversation", JSON.stringify(messages));
      const response = await assistArticle(formData);
      if (!response.ok) {
        setStatus(response.error);
        return;
      }
      setMessages([...nextMessages, { role: "assistant", text: response.text }]);
    } catch {
      setStatus("AI assistance could not complete. Please try again.");
    } finally {
      setIsWorking(false);
    }
  }

  function replaceStoryText() {
    const latestReply = [...messages].reverse().find((entry) => entry.role === "assistant");
    const bodyField = document.getElementById("story-body") as HTMLTextAreaElement | null;
    if (!bodyField || !latestReply) return;
    bodyField.value = latestReply.text;
    bodyField.dispatchEvent(new Event("input", { bubbles: true }));
    setStatus("Latest AI reply added to the story. Review it before saving.");
  }

  function clearConversation() {
    setMessages([]);
    setStatus("");
  }

  return (
    <section className="ai-assistant">
      <div className="ai-assistant-header">
        <div>
          <p className="eyebrow">CAMPUS BUZZ AI</p>
          <h2>Article writing chat</h2>
        </div>
        <span className="ai-assistant-online"><i aria-hidden="true" /> Online</span>
      </div>
      <div className="ai-chat">
        <div className="ai-chat-toolbar">
          <label>
            <span>Assistant mode</span>
            <select
              value={mode}
              onChange={(event) => setMode(event.target.value as AssistantMode)}
            >
              <option value="write">Write from notes</option>
              <option value="edit">Edit and restructure</option>
              <option value="polish">Polish grammar and flow</option>
            </select>
          </label>
          {messages.length > 0 && (
            <button className="ai-chat-clear" onClick={clearConversation} type="button">
              Clear chat
            </button>
          )}
        </div>
        <div className="ai-chat-messages" aria-live="polite">
          {messages.length === 0 ? (
            <div className="ai-chat-empty">
              <span aria-hidden="true">✳</span>
              <strong>Ask Campus Buzz AI</strong>
              <p>
                Write from notes, edit your current story, or polish it for a cleaner newsroom style.
              </p>
            </div>
          ) : (
            messages.map((entry, index) => (
              <div
                className={`ai-chat-bubble ai-chat-bubble-${entry.role}`}
                key={`${entry.role}-${index}`}
              >
                <span>{entry.role === "assistant" ? "Campus Buzz AI" : "You"}</span>
                <p>{entry.text}</p>
              </div>
            ))
          )}
          {isWorking && (
            <div className="ai-chat-bubble ai-chat-bubble-assistant ai-chat-typing">
              <span>Campus Buzz AI</span>
              <p><i /><i /><i /></p>
            </div>
          )}
          <div ref={messagesEndRef} />
        </div>
        <form
          className="ai-chat-compose"
          onSubmit={(event) => {
            event.preventDefault();
            void sendMessage();
          }}
        >
          <textarea
            aria-label="Message Campus Buzz AI"
            value={message}
            onChange={(event) => setMessage(event.target.value)}
            onKeyDown={(event) => {
              if (event.key === "Enter" && !event.shiftKey) {
                event.preventDefault();
                void sendMessage();
              }
            }}
            placeholder={
              mode === "write"
                ? "Describe the article you want..."
                : "Ask AI to change or improve the story..."
            }
            maxLength={1000}
          />
          <button disabled={!message.trim() || isWorking} type="submit" aria-label="Send message">
            <span aria-hidden="true">➤</span>
          </button>
        </form>
      </div>
      <div className="ai-assistant-actions">
        <p>AI can make mistakes. Review every fact before saving or publishing.</p>
        {messages.some((entry) => entry.role === "assistant") && (
          <button className="news-button news-button-outline" onClick={replaceStoryText} type="button">
            Use latest reply in story
          </button>
        )}
      </div>
      {status && <p className="ai-assistant-status" role="status">{status}</p>}
    </section>
  );
}
