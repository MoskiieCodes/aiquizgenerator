# Ollama Model Selection Guide

## 🚨 Current Issue
You're using **llama3.1** which is timing out because it's too large/slow without GPU acceleration.

## ✅ Recommended Solution
Switch to **llama3.2** for the best balance of speed and quality.

---

## 📊 Model Comparison

### 🚀 llama3.2:1b (FASTEST)
```
Size:     ⚫ 1.3 GB
Speed:    ⚡⚡⚡ 15-30 seconds
Quality:  ⭐⭐⭐ Good
Hardware: Works great on any PC
```
**Install:** `ollama pull llama3.2:1b`

**Use when:**
- Testing the plugin
- Low-end PC or laptop
- Need very fast results
- Generating simple questions

---

### ⭐ llama3.2 (RECOMMENDED)
```
Size:     ⚫⚫ 2 GB  
Speed:    ⚡⚡ 30-60 seconds
Quality:  ⭐⭐⭐⭐ Very Good
Hardware: Works well on most PCs
```
**Install:** `ollama pull llama3.2`

**Use when:**
- General question generation
- Good balance of speed/quality
- Most common use case
- **This is what you should use!**

---

### 💎 mistral (BEST QUALITY)
```
Size:     ⚫⚫⚫⚫ 4.1 GB
Speed:    ⚡ 60-120 seconds  
Quality:  ⭐⭐⭐⭐⭐ Excellent
Hardware: Needs decent PC or GPU
```
**Install:** `ollama pull mistral`

**Use when:**
- Creating important exam questions
- Need highest quality output
- Have a good PC with GPU
- Can wait longer for results

---

### 🐌 llama3.1 (YOUR CURRENT - TOO SLOW)
```
Size:     ⚫⚫⚫⚫⚫ 4.7 GB
Speed:    ⚠️ 90-180 seconds (TIMEOUT RISK!)
Quality:  ⭐⭐⭐⭐⭐ Excellent
Hardware: Requires GPU for acceptable speed
```
**Already installed**

**Problems:**
- ❌ Times out after 120 seconds on CPU
- ❌ Uses too much RAM
- ❌ Too slow for regular use
- ✅ Only worth using if you have NVIDIA GPU

---

## 🔧 How to Switch Models

### Method 1: Web Interface (Easiest)
1. Go to: `http://localhost/moodle/local/ai_quiz_generator/check_ollama_models.php`
2. Click **"Use This"** button next to `llama3.2`
3. Done! ✅

### Method 2: Plugin Settings
1. Go to: **Site Administration → Plugins → Local → AI Quiz Generator**
2. Change **Model** field to: `llama3.2`
3. Click **Save changes**

### Method 3: Command Line
```bash
# Pull the model
ollama pull llama3.2

# Test it
ollama run llama3.2 "Say hello"

# Update in Moodle settings manually
```

---

## ⚡ Speed Comparison (2 Questions)

| Model | CPU (no GPU) | With GPU |
|-------|--------------|----------|
| llama3.2:1b | 15-30 sec ✅ | 5-10 sec ⚡ |
| llama3.2 | 30-60 sec ✅ | 10-20 sec ⚡ |
| llama3.1 | 90-180 sec ⚠️ | 30-60 sec ✅ |
| mistral | 60-120 sec ⚠️ | 20-40 sec ✅ |

**Legend:**
- ⚡ Very Fast (recommended)
- ✅ Acceptable speed
- ⚠️ Slow (may timeout)

---

## 🎯 Quality Comparison

**Question: "What is photosynthesis?"**

### llama3.2:1b Output
```
Simple, correct, but basic.
Good enough for most quiz questions.
```
⭐⭐⭐ Rating: **Good**

### llama3.2 Output  
```
Well-structured, accurate, appropriate difficulty.
Includes good distractors in multiple choice.
```
⭐⭐⭐⭐ Rating: **Very Good** 👈 **BEST CHOICE**

### llama3.1 / mistral Output
```
Excellent detail, nuanced questions.
Perfect distractors, exam-quality.
```
⭐⭐⭐⭐⭐ Rating: **Excellent** (but too slow)

---

## 💡 Recommendations by Use Case

### 📝 Creating Practice Quizzes
**Use:** `llama3.2` or `llama3.2:1b`
- Fast turnaround
- Good enough quality
- Generate many questions quickly

### 📚 Creating Graded Assignments  
**Use:** `llama3.2`
- Good quality
- Reasonable speed
- Reliable output

### 🎓 Creating Final Exams
**Use:** `mistral` (if you have GPU) or `llama3.2`
- Higher quality questions
- Worth the wait
- Review carefully before using

### 🧪 Testing/Development
**Use:** `llama3.2:1b`
- Very fast iteration
- Good for debugging
- Low resource usage

---

## 🔍 How to Check Your GPU

### Windows
1. Open **Task Manager** (Ctrl+Shift+Esc)
2. Go to **Performance** tab
3. Look for **GPU** section
4. If you see NVIDIA GPU → Ollama can use it ✅
5. If only "Intel Graphics" → CPU only ⚠️

### Check if Ollama is using GPU
```bash
# Run a model and watch the output
ollama run llama3.2 "test"

# Look for messages like:
# "loaded model to GPU"  ✅ Using GPU
# "loaded model to CPU"  ⚠️ Not using GPU
```

---

## 📈 Optimization Tips

### Make Generation Faster

1. **Use smaller model** (most important!)
   - Switch from llama3.1 → llama3.2

2. **Generate fewer questions at once**
   - 2-3 questions: Fast ⚡
   - 5-10 questions: Slower 🐌
   - 20+ questions: Very slow 🐌🐌

3. **Disable "Use Course Content"**
   - Smaller prompt = faster generation
   - Only use when you need content-specific questions

4. **Preload the model**
   ```bash
   ollama run llama3.2
   # Keep this terminal open
   # First generation will be faster
   ```

5. **Close other programs**
   - Free up RAM and CPU
   - Especially Chrome (RAM hog)

---

## 🛠️ Troubleshooting

### Still timing out after switching to llama3.2?

1. **Check Ollama is running**
   ```bash
   ollama serve
   ```

2. **Verify model is installed**
   ```bash
   ollama list
   ```

3. **Test model directly**
   ```bash
   ollama run llama3.2 "Hello"
   ```

4. **Check system resources**
   - Open Task Manager
   - Watch RAM usage (should have 4+ GB free)
   - Watch CPU usage during generation

5. **Try the smallest model**
   ```bash
   ollama pull llama3.2:1b
   ```
   Then switch to it in plugin settings

---

## 📞 Quick Reference Commands

```bash
# List installed models
ollama list

# Pull recommended model
ollama pull llama3.2

# Pull fastest model  
ollama pull llama3.2:1b

# Pull best quality model
ollama pull mistral

# Test a model
ollama run llama3.2 "Generate a math question"

# Remove old model to save space
ollama rm llama3.1

# Check Ollama status
curl http://localhost:11434/api/tags
```

---

## ✅ Action Plan

1. **Right now:** Pull llama3.2
   ```bash
   ollama pull llama3.2
   ```

2. **Then:** Switch in Moodle
   - Use `check_ollama_models.php` OR
   - Change in plugin settings

3. **Test:** Run test generation
   - Go to `test_ollama_generation.php`
   - Should complete in 30-60 seconds

4. **Generate:** Create real questions
   - Start with 2-3 questions
   - Once it works, increase to 5-10

5. **Optional:** If still too slow, try llama3.2:1b

---

## 🎉 Success Criteria

You'll know it's working when:
- ✅ Test generation completes in < 60 seconds
- ✅ No timeout errors
- ✅ Questions look reasonable quality
- ✅ You can generate 5+ questions without issues

---

**Bottom Line:** Switch to `llama3.2` now and your timeout problems will be solved! 🚀
