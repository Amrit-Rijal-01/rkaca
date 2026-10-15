<!-- Floating WhatsApp Button -->
<a href="https://wa.me/9779860675996" 
   target="_blank" 
   rel="noopener noreferrer" 
   class="whatsapp-floating-btn" 
   aria-label="Chat with us on WhatsApp" 
   title="Chat with us on WhatsApp">
    <img src="{{ asset('images/whatsapp.svg') }}" alt="WhatsApp" width="60" height="60">
</a>

<style>
    .whatsapp-floating-btn {
        position: fixed;
        bottom: 24px;
        right: 24px;
        width: 60px;
        height: 60px;
        border-radius: 50%;
        background-color: #ffffff;
        box-shadow: 0 4px 18px rgba(0, 0, 0, 0.25);
        display: flex;
        align-items: center;
        justify-content: center;
        z-index: 99999;
        transition: transform 0.3s cubic-bezier(0.34, 1.56, 0.64, 1), box-shadow 0.3s ease;
        text-decoration: none;
    }

    .whatsapp-floating-btn:hover {
        transform: scale(1.12);
        box-shadow: 0 8px 26px rgba(37, 211, 102, 0.55);
    }

    .whatsapp-floating-btn img {
        width: 100%;
        height: 100%;
        display: block;
        border-radius: 50%;
    }

    @media (max-width: 768px) {
        .whatsapp-floating-btn {
            bottom: 20px;
            right: 20px;
            width: 52px;
            height: 52px;
        }
    }
</style>
