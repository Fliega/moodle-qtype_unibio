# Images, lost connections and the interaction log

Reference for the protection of images, restored answers and the record of a student's steps.

## Protection of images

Students never get the uploaded file. The server draws each image anew, so the file name and everything stored in the
file (title, author, place of a photo) are gone. Animated GIF files become still images. In addition, each question has
two settings:

- **Tilt images slightly** (on for new questions): each attempt shows the images turned by 0.5 to 1.5 degrees with
  slightly different margins, so that searching the web for an image is harder. Nothing is cut off, and grading does not
  change.
- **Watermark** (off for new questions): faint text all over the image. Choose any of the code of the attempt, full
  name, username, ID number and email address.

Names and numbers in a watermark are those of the person who looks at the image. A student sees their own, a teacher who
reviews an attempt sees the teacher's. The code stands for the attempt: under *Find the attempt of a watermark*
(`/question/type/unibio/trace.php`, linked in the question form), people who may see the grades of the activity get the
user, the question and the time. People who may see grades nowhere have no permission to open the page. Codes change when
a course is restored from a backup.

Neither setting can prevent photos of the screen, and a watermark can be removed with some effort.

## Lost connections and the interaction log

Each change is kept in the browser at once. If the page is opened again in the same browser before the quiz has saved
the answer, also after a new login, the question restores it and says so. An answer that the server has got before is not
restored, and if the answer was changed in another tab or on another device in the meantime, the saved one counts.

The copy is deleted when the quiz has saved the answer automatically, after the quiz was submitted in the same login,
and whenever a biology question is opened: if the answer has arrived there, if the attempt is finished, if the copy is older than one
day (up to two days if the clock of the computer was set back), or if it belongs to somebody else. If nobody opens a biology question in this browser again, it stays until the
data of the browser is cleared.

Four cases can still lose an answer. Changes in a page that is outdated, because the attempt was continued elsewhere, are not
saved by Moodle. And if the server takes more than 30 seconds to answer an automatic save, a change made in the meantime may
not come back after a lost connection. The same can happen if the clock of the computer is put forward before the page is
opened again. After the clock was set back, an older answer that never arrived can replace something newer that was saved on
another device.

With **Interaction log** (off for new questions), the question also records each change with its time, when the page was
opened, when an answer was restored, and when the browser lost its connection. Students see a note about it. When
reviewing an attempt, people who may see the grades of the activity find the link *Interaction log* below the question.
The page shows the answer after each step and when the server received the entry.

The log is what the browser reported. It can help with questions about a grade, but it proves nothing. Under *Site
administration > Plugins > Question types > Biology*, logs can be switched off for the whole site, and the time for
which they are kept can be set (180 days unless changed).
