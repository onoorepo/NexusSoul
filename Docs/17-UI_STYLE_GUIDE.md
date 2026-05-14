# 🎨 UI Style Guide: Cyberpunk Command Center

## 1. Visual Theme
NexusSoul uses a "Dark-Mode First" aesthetic with vibrant neon accents, inspired by cyberpunk and high-tech command centers.

### **Core Color Palette**
- **Primary Background:** `#0F172A` (Deep Slate)
- **Secondary Background:** `#1E293B` (Slate-800)
- **Accent (Neon Blue):** `#38BDF8` (Sky-400)
- **Accent (Neon Purple):** `#C084FC` (Purple-400)
- **Status (Green):** `#4ADE80` (Emerald-400) - AI Active
- **Status (Red):** `#F87171` (Red-400) - Manual Mode / Kill-switch

## 2. Typography
- **Headings:** `Inter` or `Outfit` (Bold, tracking-tight).
- **Monospace (Data):** `JetBrains Mono` or `Fira Code` (For message logs and vector IDs).
- **Body:** `Inter` (Regular, for readability).

## 3. UI Components (Livewire)

### **The "Live Cockpit" Grid**
- **Left Panel:** Scrollable WhatsApp chat history with glassmorphism effects.
- **Center Panel:** Active Agent Reasoning (Live-streamed thoughts).
- **Right Panel:** Context Sidebar (Pinecone memory snippets and Contact metadata).

### **Glassmorphism Settings**
```css
.glass-panel {
    background: rgba(30, 41, 59, 0.7);
    backdrop-filter: blur(12px);
    border: 1px solid rgba(255, 255, 255, 0.1);
    box-shadow: 0 8px 32px 0 rgba(0, 0, 0, 0.37);
}
```

## 4. Animations
- **AI Typing Indicator:** Subtle "Pulse" animation on the Sky-400 accent color.
- **Mode Switching:** 300ms "Slide & Fade" transition between Auto/Manual.
- **New Message:** "Pop-in" with a slight 5px upward bounce.

## 5. TailindCSS Presets
```javascript
// tailwind.config.js
module.exports = {
  theme: {
    extend: {
      colors: {
        'nexus-bg': '#0F172A',
        'nexus-accent': '#38BDF8',
        'nexus-neon': '#C084FC',
      },
      boxShadow: {
        'neon': '0 0 15px rgba(56, 189, 248, 0.4)',
      }
    },
  },
}
```
