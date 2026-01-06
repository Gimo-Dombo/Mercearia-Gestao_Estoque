class Toast {
  static show(message, type = 'info', duration = 5000) {
    const toastContainer = document.getElementById('toast-container');
    const toast = document.createElement('div');
    toast.className = `toast toast-${type}`;
    
    // Icon based on type
    let icon;
    switch(type) {
      case 'success':
        icon = '<i class="fas fa-check-circle"></i>';
        break;
      case 'error':
        icon = '<i class="fas fa-exclamation-circle"></i>';
        break;
      case 'warning':
        icon = '<i class="fas fa-exclamation-triangle"></i>';
        break;
      default:
        icon = '<i class="fas fa-info-circle"></i>';
    }
    
    toast.innerHTML = `${icon} ${message}`;
    toastContainer.appendChild(toast);
    
    // Show toast
    setTimeout(() => toast.classList.add('show'), 10);
    
    // Auto dismiss
    if (duration > 0) {
      setTimeout(() => {
        toast.classList.add('hide');
        setTimeout(() => toast.remove(), 300);
      }, duration);
    }
    
    // Manual dismiss
    toast.addEventListener('click', () => {
      toast.classList.add('hide');
      setTimeout(() => toast.remove(), 300);
    });
    
    return toast;
  }
  
  static success(message, duration = 5000) {
    return this.show(message, 'success', duration);
  }
  
  static error(message, duration = 5000) {
    return this.show(message, 'error', duration);
  }
  
  static info(message, duration = 5000) {
    return this.show(message, 'info', duration);
  }
  
  static warning(message, duration = 5000) {
    return this.show(message, 'warning', duration);
  }
}