# Fika Books: putting the money tabs in the FIKA sheet (once, about 5 minutes)

Claude sends you `Books.gs`, the script with the shop's key already filled in.

1. Open the **FIKA** sheet on a computer. Menu **Extensions → Apps Script**.
2. On the left, next to **Files**, click **+** → **Script**. Name it **Books** (it becomes Books.gs).
   Leave any other file there as it is.
3. Select everything in the new Books.gs box, delete it, and paste the whole script. Click **Save** (floppy disk).
4. In the bar above the code, pick **booksSetup** in the function menu, then click **Run**.
5. Google asks for permission: **Review permissions** → your account → **Advanced** → **Go to ... (unsafe)** →
   **Allow**. It is your own script; Google shows this for every script that is not published.
6. Wait for **Execution completed** (under a minute). Back in the sheet there are four new tabs and a
   **Fika Books** menu at the top (it appears the next time the sheet is opened).

## The four tabs

- **Money Out**: every expense. One row each: date, Paid or Due, category, who, what for, amount in $.
  Other currency: type the dollars you actually paid and put "€1,200 at 1.08" in Notes.
- **Money In**: money that is not a website order: sales by WhatsApp / Instagram not entered on the site,
  wholesale, events, money you put in yourself, loans. Received or Expected.
- **Shop Sales**: filled from the website every night at about 01:00. Don't type here.
- **Money Summary**: this month, last month and since the start; month by month; where the money goes;
  what is still to pay; money still with the courier. Set the candy landing cost per kg in the yellow cell.

Don't rename these tabs or the categories. Running booksSetup again is safe: it never deletes what you typed.
