document.addEventListener('DOMContentLoaded', function() {
    
    const menuToggle = document.querySelector('.menu-toggle');
    const navLinks = document.querySelector('.nav-links');
    
    if (menuToggle) {
        menuToggle.addEventListener('click', function() {
            navLinks.classList.toggle('active');
            const icon = this.querySelector('i');
            if (icon.classList.contains('fa-bars')) {
                icon.classList.remove('fa-bars');
                icon.classList.add('fa-times');
            } else {
                icon.classList.remove('fa-times');
                icon.classList.add('fa-bars');
            }
        });
    }
    
    const navItems = document.querySelectorAll('.nav-links a');
    navItems.forEach(item => {
        item.addEventListener('click', function() {
            navLinks.classList.remove('active');
            if (menuToggle) {
                const icon = menuToggle.querySelector('i');
                icon.classList.remove('fa-times');
                icon.classList.add('fa-bars');
            }
        });
    });
    
    const filterButtons = document.querySelectorAll('.filter-btn');
    const artworkCards = document.querySelectorAll('.artwork-card');
    
    if (filterButtons.length > 0) {
        filterButtons.forEach(button => {
            button.addEventListener('click', function() {
                filterButtons.forEach(btn => btn.classList.remove('active'));
                this.classList.add('active');
                
                const filterValue = this.getAttribute('data-filter');
                
                artworkCards.forEach(card => {
                    if (filterValue === 'all' || card.getAttribute('data-category') === filterValue) {
                        card.style.display = 'block';
                        setTimeout(() => {
                            card.style.opacity = '1';
                            card.style.transform = 'translateY(0)';
                        }, 10);
                    } else {
                        card.style.opacity = '0';
                        card.style.transform = 'translateY(20px)';
                        setTimeout(() => {
                            card.style.display = 'none';
                        }, 300);
                    }
                });
            });
        });
    }
    
    artworkCards.forEach(card => {
        card.addEventListener('mouseenter', function() {
            this.style.transform = 'translateY(-10px)';
        });
        
        card.addEventListener('mouseleave', function() {
            if (!this.style.display || this.style.display === 'block') {
                this.style.transform = 'translateY(0)';
            }
        });
    });
    
    const faqItems = document.querySelectorAll('.faq-item');
    
    faqItems.forEach(item => {
        const question = item.querySelector('.faq-question');
        
        question.addEventListener('click', function() {
            faqItems.forEach(otherItem => {
                if (otherItem !== item && otherItem.classList.contains('active')) {
                    otherItem.classList.remove('active');
                }
            });
            
            item.classList.toggle('active');
        });
    });
    
    const contactForm = document.getElementById('contactForm');
    
    if (contactForm) {
        contactForm.addEventListener('submit', function(e) {
            e.preventDefault();
            
            const name = document.getElementById('name').value;
            const email = document.getElementById('email').value;
            const subject = document.getElementById('subject').value;
            const message = document.getElementById('message').value;
            
            const submitBtn = contactForm.querySelector('button[type="submit"]');
            const originalText = submitBtn.textContent;
            
            submitBtn.textContent = 'Envoi en cours...';
            submitBtn.disabled = true;
            
            setTimeout(() => {
                const successMsg = document.createElement('div');
                successMsg.className = 'success-message';
                successMsg.innerHTML = `
                    <div style="text-align: center; padding: 2rem;">
                        <div style="font-size: 3rem; color: #C1272D; margin-bottom: 1rem;">🇹🇳</div>
                        <h3 style="color: #C1272D;">Message envoyé avec succès !</h3>
                        <p>Merci <strong>${name}</strong>, nous avons bien reçu votre message concernant <strong>${subject}</strong> et nous vous répondrons dans les plus brefs délais.</p>
                        <p style="font-style: italic; margin-top: 1rem;">À bientôt, l'équipe Art Tunisien</p>
                    </div>
                `;
                successMsg.style.cssText = `
                    background: #F8F5F0;
                    color: #333;
                    padding: 1.5rem;
                    border-radius: 10px;
                    margin-top: 1.5rem;
                    border: 2px solid #E6B87E;
                    box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
                `;
                
                contactForm.parentNode.replaceChild(successMsg, contactForm);
                
                setTimeout(() => {
                    successMsg.style.opacity = '0';
                    successMsg.style.transition = 'opacity 0.5s';
                    setTimeout(() => {
                        const formContainer = document.querySelector('.contact-form-container');
                        const newForm = contactForm.cloneNode(true);
                        newForm.reset();
                        formContainer.appendChild(newForm);
                        successMsg.remove();
                        
                        newForm.addEventListener('submit', function(e) {
                            e.preventDefault();
                            alert('Merci pour votre message! Dans un site réel, le formulaire enverrait les données à un serveur.');
                        });
                    }, 500);
                }, 5000);
            }, 1500);
        });
    }
    
    // Newsletter
    const newsletterForm = document.querySelector('.newsletter-form');
    
    if (newsletterForm) {
        newsletterForm.addEventListener('submit', function(e) {
            e.preventDefault();
            
            const emailInput = this.querySelector('input[type="email"]');
            const submitBtn = this.querySelector('button[type="submit"]');
            const originalText = submitBtn.textContent;
            
            submitBtn.textContent = 'Inscription...';
            submitBtn.disabled = true;
            
            setTimeout(() => {
                submitBtn.textContent = 'Inscrit !';
                submitBtn.style.background = '#E6B87E';
                submitBtn.style.color = '#1A1A1A';
                
                const confirmation = document.createElement('p');
                confirmation.textContent = `Merci ! Vous êtes maintenant inscrit à notre newsletter.`;
                confirmation.style.cssText = `
                    color: white;
                    margin-top: 1rem;
                    font-weight: 500;
                    background: rgba(0, 0, 0, 0.2);
                    padding: 0.5rem 1rem;
                    border-radius: 50px;
                    display: inline-block;
                `;
                
                this.appendChild(confirmation);
                
                setTimeout(() => {
                    submitBtn.textContent = originalText;
                    submitBtn.disabled = false;
                    submitBtn.style.background = '';
                    submitBtn.style.color = '';
                    confirmation.remove();
                    emailInput.value = '';
                }, 5000);
            }, 1500);
        });
    }
    
    function animateOnScroll() {
        const elements = document.querySelectorAll('.feature-card, .artist-card, .artwork-card, .pattern-item, .region-card, .workshop-card');
        
        elements.forEach(element => {
            const elementTop = element.getBoundingClientRect().top;
            const windowHeight = window.innerHeight;
            
            if (elementTop < windowHeight - 100) {
                element.style.opacity = '1';
                element.style.transform = 'translateY(0)';
            }
        });
    }
    
    const animatedElements = document.querySelectorAll('.feature-card, .artist-card, .artwork-card, .pattern-item, .region-card, .workshop-card');
    animatedElements.forEach(el => {
        el.style.opacity = '0';
        el.style.transform = 'translateY(20px)';
        el.style.transition = 'opacity 0.5s ease, transform 0.5s ease';
    });
    
    window.addEventListener('scroll', animateOnScroll);
    animateOnScroll();
    
    const floatingShapes = document.querySelectorAll('.floating-shape');
    floatingShapes.forEach(shape => {
    });
});