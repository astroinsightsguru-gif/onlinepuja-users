# OnlinePuja video workflow

## What the Manager supports now

- **FFmpeg motion reel:** the VPS moves a supplied or available still image for 12 seconds and adds the configured brand overlay. It is a free render step, not text-to-video, narration, or automatic publishing. Review the result before creating a social post.
- **Kaggle GPU video job:** the Manager stores an educational video prompt and returns a job ID. A private Kaggle Notebook must be running with GPU access to claim and render it. GPU quota, availability, model downloads, and runtime are controlled by Kaggle and are not guaranteed free capacity.
- **Long-form episodes:** not yet rendered or uploaded. The Manager now reports this as unavailable instead of showing a made-up URL or claiming YouTube publication.

## Enable the Kaggle worker

1. In the server's AI Vault, set `ai_worker_token` to a newly generated, unique random secret. Do not reuse the removed hard-coded token or paste the secret into source control.
2. In a private Kaggle Notebook, enable GPU and add a Kaggle Secret named `ONLINEPUJA_WORKER_TOKEN` containing the same value. Read it without printing it:

   ```python
   from kaggle_secrets import UserSecretsClient
   import os
   os.environ['WORKER_TOKEN'] = UserSecretsClient().get_secret('ONLINEPUJA_WORKER_TOKEN')
   ```

3. Load `scripts/kaggle_worker/kaggle_batch_worker.py` into the notebook. Install the dependencies listed at its top, then run it. It checks for a CUDA GPU and secret before contacting production, claims video jobs once, uploads only a real rendered MP4, and reports render failures.
4. In Manager → Social Studio, select **Kaggle GPU video generation**, enter the topic and reviewed source notes, queue it, then check its job ID. A completed render still needs human review and a separate approved social post.

In the educational episode studio, save drafts with their edition, chapter and verse references. **Build scene plan from script** estimates scene timings and inserts placeholders for visuals and references. The estimates need editorial review. Drafts can be reopened from **Open drafts**.

The notebook uses CogVideoX-2B. Check the model's license, provider terms, and the current Kaggle quota before using generated work commercially. Do not put scripture claims or quotations into a video without checking the cited edition and passage. The prompt is a creative instruction, not a source verification system.

## ComfyUI

The ComfyUI host is not currently healthy/reachable through its public edge. It is not part of the active render chain. Reconnect and test its API workflow before presenting it as an available provider.
