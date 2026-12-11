---

### **Note: Setting Up a Local Email Testing Environment with Docker and MailHog**

#### **1. What is MailHog and Why Use It?**

MailHog is a local email-catching tool. Instead of sending emails out to the real internet (like to a real Gmail account), it runs a fake email server on your computer that "catches" every email your application sends. You can then view these emails in a simple web interface.

**Key Advantages for Development:**
*   **Prevent Spam:** You never have to worry about accidentally sending hundreds of test emails to real users or clients.
*   **Instant Delivery:** Emails are caught instantly, with no network delay.
*   **No Limits:** It's completely free and has no sending limits, unlike free tiers of services like Mailtrap.
*   **Works Offline:** You can test email functionality even without an internet connection.
*   **Easy to Use:** The web interface is clean and simple.

We will use **Docker** to run MailHog because it's the cleanest and easiest way. It keeps MailHog isolated from the rest of your system and can be started or stopped with a single command.

#### **2. Prerequisites: Install Docker Desktop**

Before you begin, you must have Docker Desktop installed and running on your computer.

*   **Download Link:** [https://www.docker.com/products/docker-desktop/](https://www.docker.com/products/docker-desktop/)
*   Download the version for your operating system (Windows/Mac/Linux).
*   After installation, **start the Docker Desktop application**. You should see a small whale icon in your system tray or menu bar.

#### **3. Step 1: Start the MailHog Service**

This single command will download the official MailHog image (if you don't have it) and start the service in the background.

Open your computer's terminal (PowerShell, Windows Terminal, or Terminal on Mac) and run the following command:

```bash
docker run -d --name=mailhog -p 1025:1025 -p 8025:8025 mailhog/mailhog
```

**Understanding the Command:**
*   `docker run`: The basic command to create and run a new Docker container.
*   `-d`: Stands for "detach". It runs the container in the background so you can continue using your terminal.
*   `--name=mailhog`: Gives the container a simple, memorable name (`mailhog`) so we can easily manage it later.
*   `-p 1025:1025`: This is **Port Mapping**. It connects port `1025` on your computer to port `1025` inside the container. This is the **SMTP port** where MailHog listens for incoming emails.
*   `-p 8025:8025`: This also maps a port. It connects port `8025` on your computer to port `8025` inside the container. This is the **Web UI port** where you can view the emails.
*   `mailhog/mailhog`: The name of the official MailHog image on Docker Hub.

#### **4. Step 2: Verify MailHog is Running**

Open your web browser and navigate to the following address:

`http://localhost:8025`

You should see the MailHog web interface with an empty inbox. This confirms that the service is running correctly.

#### **5. Step 3: Configure Your Laravel Project (`.env`)**

Now, you need to tell your Laravel application to send all its emails to MailHog instead of Mailtrap.

1.  Open the `.env` file in the root of your **backend (Laravel) project**.
2.  Find the `MAIL_` configuration variables and change them to match the following:

    ```env
    MAIL_MAILER=smtp
    MAIL_HOST=localhost
    MAIL_PORT=1025
    MAIL_USERNAME=null
    MAIL_PASSWORD=null
    MAIL_ENCRYPTION=null
    MAIL_FROM_ADDRESS="hello@example.com"
    MAIL_FROM_NAME="${APP_NAME}"
    ```
    *   **Why these settings?** We are telling Laravel to use the standard `smtp` driver, connect to the server on `localhost` at port `1025`, and use no authentication (`USERNAME`, `PASSWORD`, `ENCRYPTION` are all `null`).

3.  **Crucial Final Step:** After saving the `.env` file, go to your backend project's terminal and clear the configuration cache. This forces Laravel to read your new settings.

    ```bash
    php artisan config:cache
    ```

#### **6. Step 4: Test Everything**

1.  Keep the MailHog web interface (`http://localhost:8025`) open in your browser.
2.  Go to your frontend application.
3.  Use a feature that sends an email, like the "Forgot Password" page.
4.  Submit the form.

You should see the email appear instantly in the MailHog inbox.

#### **7. Managing the MailHog Container (Bonus Commands)**

You don't need to run the `docker run` command ever again for this project. You can now manage the container with these simple commands:

*   **To see all running containers:**
    ```bash
    docker ps
    ```
*   **To stop MailHog:**
    ```bash
    docker stop mailhog
    ```
*   **To start it again later:**
    ```bash
    docker start mailhog
    ```
*   **To completely remove the container (if you want to start fresh):**
    ```bash
    docker rm -f mailhog
    ```