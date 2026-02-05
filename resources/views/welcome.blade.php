<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Send to Teams</title>
  <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100 flex items-center justify-center min-h-screen">
  <div class="bg-white p-8 rounded-xl shadow-lg w-full max-w-md">
    <h1 class="text-2xl font-bold mb-6 text-center">Send Message to Teams</h1>
    <form id="teamsForm" class="space-y-4">
      <div>
        <label class="block mb-1 font-medium">Your Name</label>
        <input type="text" name="name" required class="w-full border border-gray-300 rounded px-3 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500">
      </div>
      <div>
        <label class="block mb-1 font-medium">Message</label>
        <textarea name="message" required rows="4" class="w-full border border-gray-300 rounded px-3 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500"></textarea>
      </div>
      <button type="submit" class="w-full bg-blue-600 text-white py-2 rounded hover:bg-blue-700 transition">Send to Teams</button>
    </form>
    <p id="status" class="mt-4 text-center text-gray-600"></p>
  </div>

  <script>
    const form = document.getElementById('teamsForm');
    const status = document.getElementById('status');

    form.addEventListener('submit', async (e) => {
      e.preventDefault();

      const name = form.name.value.trim();
      const message = form.message.value.trim();

      if (!name || !message) return;

      // Replace with your Teams Incoming Webhook URL
      const webhookUrl = "YOUR_TEAMS_WEBHOOK_URL";

      const payload = {
        text: `**${name}** says:\n${message}`
      };

      try {
        const response = await fetch(webhookUrl, {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json'
          },
          body: JSON.stringify(payload)
        });

        if (response.ok) {
          status.textContent = "Message sent successfully!";
          status.classList.remove("text-red-600");
          status.classList.add("text-green-600");
          form.reset();
        } else {
          throw new Error('Failed to send message');
        }
      } catch (err) {
        status.textContent = "Error sending message. Try again.";
        status.classList.remove("text-green-600");
        status.classList.add("text-red-600");
        console.error(err);
      }
    });
  </script>
</body>
</html>
