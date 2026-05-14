# 🔄 User Flows: The Message Journey

## 1. Incoming Message Flow (Auto-Pilot)
Describes the path when the AI handles everything autonomously.

```mermaid
sequenceDiagram
    participant U as WhatsApp User
    participant W as WAHA API
    participant N as NexusSoul (Router)
    participant A as NexusAgent (Gemini)
    participant P as Pinecone (Memory)

    U->>W: Sends "Price of Service X?"
    W->>N: Webhook POST
    N->>P: Query: "Price of Service X"
    P-->>N: Context: "Service X is $50"
    N->>A: Context + Message
    A-->>N: "Service X costs $50. Want to buy?"
    N->>W: API: sendText
    W->>U: Delivers Response
```

## 2. Admin Review Flow (Gatekeeper)
Describes the human-in-the-loop workflow.

1. **User** sends a complex query.
2. **NexusSoul** recognizes `Gatekeeper` mode.
3. **AI** drafts a reply based on memory.
4. **NexusSoul** creates an `ApprovalRequest` record.
5. **Admin** sees a notification on the Dashboard.
6. **Admin** approves, edits, or rejects the draft.
7. **If Approved:** Message is sent to User via WhatsApp.

## 3. Copilot Suggestion Flow
1. **User** sends a message.
2. **AI** silently analyzes intent and sentiment.
3. **AI** generates 3 suggested replies.
4. **Dashboard** updates in real-time with the suggestions.
5. **Admin** clicks a suggestion to instantly send it, saving typing time.

## 4. Autonomous Agent Task Flow (Reason & Act)
1. **Admin/User** triggers a task: "Find 5 potential leads in Dubai."
2. **NexusAgent** enters a loop:
    - **Thought:** I need to search for Dubai business directories.
    - **Action:** Call `WebSearchTool`.
    - **Observation:** Found list of directories.
    - **Thought:** I will visit the first directory and scrape emails.
    - **Action:** Call `ContactScraperTool`.
3. **NexusAgent** provides a final summary report to the Admin via WhatsApp.

## 5. Smart Handoff (Sentiment Escalation)
1. **User** sends: "I'm extremely angry about my order!"
2. **AI** detects `high` negativity/sentiment.
3. **System** automatically toggles mode from `Auto-Pilot` to `Manual`.
4. **System** alerts Admin: "⚠️ Angry user detected! Human intervention required."
