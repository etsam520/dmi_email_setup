<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <meta name="csrf-token" content="{{csrf_token()}}">
  <title>Send Teams Message</title>
  <script src="https://cdn.tailwindcss.com"></script>
</head>

<body class="min-h-screen bg-gradient-to-br from-blue-100 to-indigo-200 flex items-center justify-center p-4">

  <div class="bg-white w-full max-w-lg rounded-2xl shadow-xl overflow-hidden">

    <!-- Header -->
    <div class="bg-gradient-to-r from-blue-600 to-indigo-600 p-6 text-white">
      <h1 class="text-2xl font-bold">Microsoft Teams Messenger</h1>
      <p class="text-sm opacity-90">Send a custom message to an Azure AD user</p>
    </div>

    <!-- Form -->
    <form id="teamsForm" class="p-6 space-y-5">

      <!-- User Select -->
      <div>
        <label class="block text-sm font-medium mb-1">Select User</label>
        <select
          id="userSelect"
          class="w-full rounded-lg border border-gray-300 px-4 py-2 focus:ring-2 focus:ring-blue-500 focus:outline-none"
        >
          <option value="">Loading users...</option>
        </select>
      </div>

      <!-- Message -->
      <div>
        <label class="block text-sm font-medium mb-1">Message</label>
        <textarea
          name="message"
          rows="4"
          class="w-full rounded-lg border border-gray-300 px-4 py-2 focus:ring-2 focus:ring-blue-500 focus:outline-none"
          placeholder="Type at least 30 characters..."
        ></textarea>
      </div>

      <!-- Button -->
      <button
        type="button"
        id="sendButton"
        disabled
        class="w-full bg-blue-600 text-white py-3 rounded-lg font-semibold hover:bg-blue-700 transition disabled:opacity-50"
      >
        Send Message
      </button>

      <!-- Status -->
      <p id="status" class="text-center text-sm"></p>
    </form>
  </div>

  <script>
    const form = document.getElementById("teamsForm");
    const status = document.getElementById("status");
    const userSelect = document.getElementById("userSelect");
    const sendButton = document.getElementById("sendButton");
    const messageInput = form.message;

    const USERS_API = "/users";
    const SEND_API = "/sendMessage";

    // Load users
    async function loadUsers() {
      try {
        const res = await fetch(USERS_API);
        const users = await res.json();

        userSelect.innerHTML = '<option value="">Select a user</option>';

        users.forEach(user => {
          const option = document.createElement("option");
          option.value = user.id;
          option.textContent = `${user.displayName} (${user.mail || user.userPrincipalName})`;
          userSelect.appendChild(option);
        });
      } catch (err) {
        userSelect.innerHTML = '<option value="">Failed to load users</option>';
        console.error(err);
      }
    }

    loadUsers();

    // Enable button only when valid
    function validateForm() {
    console.log(messageInput.value.trim().length);
      const isValid =
        messageInput.value.trim().length >= 30;

      sendButton.disabled = !isValid;
      status.textContent = "";
    }

    messageInput.addEventListener("input", validateForm);
    userSelect.addEventListener("change", validateForm);

    // Send message
    sendButton.addEventListener("click", async () => {
      const payload = {
        userId: userSelect.value,
        message: messageInput.value.trim()
      };

      if (!payload.userId || !payload.message) return;

      status.textContent = "Sending...";
      status.className = "text-center text-sm text-gray-500";
      sendButton.disabled = true;

      try {
        const res = await fetch(SEND_API, {
          method: "POST",
          headers: { "Content-Type": "application/json", "X-CSRF-Token" : document.querySelector('meta[name="csrf-token"]').getAttribute('content')},
          body: JSON.stringify(payload)
        });

        if (!res.ok) throw new Error();

        status.textContent = "✅ Message sent successfully!";
        status.className = "text-center text-sm text-green-600";
        form.reset();
        sendButton.disabled = true;

      } catch (err) {
        status.textContent = "❌ Failed to send message.";
        status.className = "text-center text-sm text-red-600";
        console.error(err);
      }
    });
  </script>

</body>
</html>
