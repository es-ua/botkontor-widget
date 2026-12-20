"""Botkontor chat: tell the chat who is signed in (docs/identity.md).

pip install pyjwt
"""
import os
import time

import jwt  # PyJWT

SECRET = os.environ["BOTKONTOR_IDENTITY_SECRET"]  # dashboard → bot → Embed → Signed-in visitors


def botkontor_token(user, lifetime=3600):
    """A one-hour token for the signed-in user.

    `user`: dict with "id", "name", and "email" / "phone" (E.164) only if your
    site has confirmed them.
    """
    now = int(time.time())
    claims = {"sub": str(user["id"]), "iat": now, "exp": now + lifetime}
    for key in ("name", "email", "phone"):
        if user.get(key):
            claims[key] = str(user[key])
    return jwt.encode(claims, SECRET, algorithm="HS256")


# Django:
#
# from django.contrib.auth.decorators import login_required
# from django.http import JsonResponse
# from django.views.decorators.http import require_POST
#
# @require_POST
# @login_required
# def botkontor_token_view(request):
#     u = request.user
#     token = botkontor_token({"id": u.pk, "name": u.get_full_name(), "email": u.email})
#     response = JsonResponse({"token": token})
#     response["Cache-Control"] = "no-store"
#     return response
#
# Flask:
#
# @app.post("/api/botkontor-token")
# @login_required
# def botkontor_token_view():
#     return {"token": botkontor_token({"id": current_user.id, "name": current_user.name})}
