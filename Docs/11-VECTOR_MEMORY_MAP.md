# 🧠 Vector Memory Map: Semantic Logic

## 1. Index Configuration (Pinecone)
NexusSoul uses a single index for all semantic operations to simplify retrieval.

- **Index Name:** `nexussoul-memory`
- **Metric:** `cosine` (Best for semantic similarity)
- **Dimensions:** 768 (Standard for `text-embedding-004`)
- **Cloud Provider:** AWS / GCP (depending on environment setup)

## 2. Namespace & Metadata Schema
To ensure high-precision retrieval, metadata is used for filtering.

| Metadata Key | Purpose | Example |
| :--- | :--- | :--- |
| `entity_type` | Categorizes the vector. | `contact_fact`, `global_rule`, `conversation_summary` |
| `contact_id` | Links to specific MySQL user. | `123` |
| `source` | Where the data came from. | `manual_entry`, `auto_summary`, `shadow_mode` |
| `content` | The raw text (for reconstruction). | "User preferred language is Arabic." |

## 3. Retrieval Logic (Similarity Search)
When a message arrives:
1. **Query Vector:** The incoming message is embedded.
2. **Filter Engine:**
   - Search vectors where `entity_type == 'global_rule'`.
   - AND search vectors where `contact_id == {CURRENT_ID}`.
3. **Ranking:** Top 3-5 results with a similarity score > 0.8 are returned.

## 4. Upsert Strategies
- **Instant Upsert:** When an admin manually adds a "Fact" about a user.
- **Batched Sync:** Every midnight, a background job (`SyncToVectorDB`) takes finished conversations, summarizes them via AI, and pushes them to Pinecone.
- **De-duplication:** Before upserting, the system checks for existing vectors with similar `content` to prevent memory bloat.

## 5. Memory Decay (Planned)
To keep the AI relevant, older facts are given a "Decay Score." 
- **Frequency-Based:** Facts used often stay at the top.
- **Recency-Based:** Newer facts override older, contradictory facts (e.g., "User changed their phone number").
