function printSection(sectionId) {
    // Get the HTML content of the section to print
    var printContent = document.getElementById(sectionId).innerHTML;
    
    // Store the original HTML of the body
    var originalContent = document.body.innerHTML;
    
    // Replace body content with just the section to print
    // We wrap it in a container to maintain some styling if needed
    document.body.innerHTML = '<div class="main-content" style="padding: 20px;">' + printContent + '</div>';
    
    // Trigger print
    window.print();
    
    // Restore original content
    document.body.innerHTML = originalContent;
    
    // Re-attach event listeners or reload page to ensure functionality returns
    // Reloading is often safer to ensure all JS bindings (like sidebar links) work correctly again
    location.reload(); 
}

/* If you were using Chart.js before, that code is below. 
   Since the current adminreports.php uses tables, this part is not active for printing tables.
*/
document.addEventListener("DOMContentLoaded", () => {
    // Existing chart initialization logic can stay here if needed for dashboard
});