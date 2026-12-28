#!/usr/bin/env node
/* Has today's RT list been loaded? Prints "OK ..." or "DUE ...". Reads rt-lists.json (the time of every RT export that
 * was applied; add a line each time, also when nothing changed). Day = Beirut. No customer data, no network. */
'use strict';
const day = t => new Intl.DateTimeFormat('en-CA', {timeZone: 'Asia/Beirut', year: 'numeric', month: '2-digit', day: '2-digit'}).format(new Date(t));
const due = (lists, now) => { const last = day(Math.max(...lists.map(Date.parse))), n = Math.round((Date.parse(day(now)) - Date.parse(last)) / 864e5); return {due: n > 0, last, days: n}; };
module.exports = {due};
if (require.main === module) { const r = due(require('./rt-lists.json'), Date.now()); console.log(r.due ? 'DUE last list ' + r.last + ', ' + r.days + (r.days === 1 ? ' day' : ' days') + ' ago' : 'OK today\'s list is in'); }
